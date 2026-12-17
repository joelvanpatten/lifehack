<?php

namespace App\Services\Quotes;

use App\Exceptions\AlphaVantageException;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * Keeps a monthly quote series in the database and refreshes it from
 * AlphaVantage only when it is actually behind.
 *
 * Every read path (dashboard, ratios) works from the database, so browsing the
 * app never spends an API call. A sync is attempted at most once per 24 hours
 * per resource, and a failed attempt backs off for an hour.
 */
class MonthlyQuoteSync
{
    private const CACHE_PREFIX = 'quotes:monthly-sync';

    public function __construct(
        private readonly AlphaVantageQuoteProvider $provider,
        private readonly MonthlyQuoteMapper $mapper,
    ) {}

    /**
     * Import a previously downloaded AlphaVantage payload. Never calls the API.
     *
     * @return array<string, mixed>
     */
    public function importFile(string $resource, string $path): array
    {
        if (! is_file($path) || ! is_readable($path)) {
            throw new AlphaVantageException("Cannot read AlphaVantage payload at {$path}.");
        }

        $payload = json_decode((string) file_get_contents($path), true);

        if (! is_array($payload)) {
            throw new AlphaVantageException("File {$path} is not valid JSON.");
        }

        $seriesKey = AlphaVantageResource::responseKey($resource);

        if (! isset($payload[$seriesKey]) || ! is_array($payload[$seriesKey])) {
            throw new AlphaVantageException("File {$path} is missing the '{$seriesKey}' series.");
        }

        return $this->store($resource, $this->mapper->map($payload[$seriesKey]));
    }

    /**
     * Refresh a resource from AlphaVantage when it is stale.
     *
     * @return array<string, mixed>
     *
     * @throws AlphaVantageException When the provider cannot be used; the stored series is left untouched.
     */
    public function sync(string $resource, bool $force = false): array
    {
        if (! $force && ! $this->needsSync($resource)) {
            return $this->result($resource, status: 'skipped', reason: 'fresh');
        }

        $throttleKey = $this->throttleKey($resource);

        if (! $force && Cache::has($throttleKey)) {
            return $this->result($resource, status: 'skipped', reason: 'throttled');
        }

        try {
            $series = $this->provider->getMonthlySeries($resource);
        } catch (AlphaVantageException $e) {
            Cache::put($throttleKey, now()->getTimestamp(), now()->addHour());

            Log::error("Monthly quote sync failed for {$resource}: {$e->getMessage()}");

            throw $e;
        }

        $result = $this->store($resource, $this->mapper->map($series));

        Cache::put($throttleKey, now()->getTimestamp(), now()->addDay());

        return $result;
    }

    public function needsSync(string $resource): bool
    {
        $model = $this->model($resource);

        $latestAsOf = $model::query()
            ->where('source', AlphaVantageResource::SOURCE)
            ->max('as_of_date');

        // Nothing ingested yet.
        if ($latestAsOf === null) {
            return true;
        }

        // A completed month is missing from the series.
        if (CarbonImmutable::parse($latestAsOf)->lt($this->lastCompletedMonthEnd())) {
            return true;
        }

        // Keep the in-progress month moving, and pick up new months promptly.
        $lastFetched = $model::query()
            ->where('source', AlphaVantageResource::SOURCE)
            ->max('fetched_at');

        return $lastFetched === null
            || CarbonImmutable::parse($lastFetched)->lt(now()->subDays(7));
    }

    public function lastSyncedAt(string $resource): ?CarbonImmutable
    {
        $latest = $this->model($resource)::query()
            ->where('source', AlphaVantageResource::SOURCE)
            ->max('fetched_at');

        return $latest ? CarbonImmutable::parse($latest) : null;
    }

    public function latestAsOfDate(string $resource): ?CarbonImmutable
    {
        $latest = $this->model($resource)::query()
            ->where('source', AlphaVantageResource::SOURCE)
            ->max('as_of_date');

        return $latest ? CarbonImmutable::parse($latest) : null;
    }

    /**
     * Stored monthly rows, oldest first, for read-only pages.
     *
     * @return Collection<int, Model>
     */
    public function series(string $resource): Collection
    {
        return $this->model($resource)::query()
            ->where('source', AlphaVantageResource::SOURCE)
            ->orderBy('quote_date')
            ->get();
    }

    /**
     * Upsert mapped rows into the resource's table.
     *
     * @param  list<array<string, string|null>>  $rows
     * @return array<string, mixed>
     */
    private function store(string $resource, array $rows): array
    {
        $model = $this->model($resource);
        $adoptInMonthRows = AlphaVantageResource::adoptsExistingMonthRows($resource);
        $fetchedAt = now();

        $inserted = 0;
        $updated = 0;

        foreach ($rows as $row) {
            if ($row['close'] === null) {
                continue;
            }

            $monthEnd = CarbonImmutable::parse($row['quote_date']);

            $attributes = [
                'quote_date' => $monthEnd->toDateString(),
                'open' => $row['open'],
                'high' => $row['high'],
                'low' => $row['low'],
                'close' => $row['close'],
                'volume' => $row['volume'],
                'source' => $row['source'],
                'as_of_date' => $row['as_of_date'],
                'fetched_at' => $fetchedAt,
            ];

            $quote = $model::query()
                ->where('quote_date', $monthEnd->toDateString())
                ->first();

            // Some series were stored using the provider's last trading day
            // rather than the calendar month-end. Move that row onto the
            // month-end bucket instead of creating a duplicate month.
            if ($quote === null && $adoptInMonthRows) {
                $quote = $model::query()
                    ->whereBetween('quote_date', [
                        $monthEnd->startOfMonth()->toDateString(),
                        $monthEnd->toDateString(),
                    ])
                    ->orderByDesc('quote_date')
                    ->first();
            }

            if ($quote !== null) {
                $quote->fill($attributes)->save();
                $updated++;

                continue;
            }

            $model::query()->create([
                'quote_date' => $monthEnd->toDateString(),
                ...$attributes,
            ]);
            $inserted++;
        }

        return $this->result($resource, status: 'synced', rows: $rows, inserted: $inserted, updated: $updated);
    }

    /**
     * @param  list<array<string, string|null>>  $rows
     * @return array<string, mixed>
     */
    private function result(
        string $resource,
        string $status,
        ?string $reason = null,
        array $rows = [],
        int $inserted = 0,
        int $updated = 0,
    ): array {
        $latest = $this->latestAsOfDate($resource);

        return [
            'resource' => $resource,
            'status' => $status,
            'reason' => $reason,
            'months' => count($rows),
            'inserted' => $inserted,
            'updated' => $updated,
            'latest_as_of_date' => $latest?->toDateString(),
        ];
    }

    private function throttleKey(string $resource): string
    {
        return self::CACHE_PREFIX.":{$resource}:throttle";
    }

    /**
     * The last day of the previous calendar month.
     */
    private function lastCompletedMonthEnd(): CarbonImmutable
    {
        return CarbonImmutable::now()->startOfMonth()->subDay();
    }

    /**
     * @return class-string<Model>
     */
    private function model(string $resource): string
    {
        return AlphaVantageResource::modelClass($resource);
    }
}

<?php

namespace App\Console\Commands\Quotes;

use App\Exceptions\AlphaVantageException;
use App\Services\Quotes\AlphaVantageResource;
use App\Services\Quotes\MonthlyQuoteSync;
use Illuminate\Console\Command;
use InvalidArgumentException;

class SyncMonthlyQuotes extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'quotes:sync-monthly
                            {resource? : Resource to sync (btc, voo). Defaults to all.}
                            {--force : Ignore the freshness check and the 24 hour throttle.}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Refresh stored monthly quotes from AlphaVantage when they are stale.';

    /**
     * Execute the console command.
     */
    public function handle(MonthlyQuoteSync $sync): int
    {
        $resources = $this->resources();

        if ($resources === null) {
            return self::FAILURE;
        }

        $force = (bool) $this->option('force');
        $rows = [];
        $failed = false;

        foreach ($resources as $resource) {
            try {
                $result = $sync->sync($resource, $force);
            } catch (AlphaVantageException|InvalidArgumentException $e) {
                $this->error(AlphaVantageResource::label($resource).': '.$e->getMessage());
                $failed = true;

                continue;
            }

            $rows[] = [
                AlphaVantageResource::label($resource),
                $result['status'],
                $result['reason'] ?? '-',
                $result['months'],
                $result['inserted'],
                $result['updated'],
                $result['latest_as_of_date'] ?? '-',
            ];
        }

        if ($rows !== []) {
            $this->table(
                ['Resource', 'Status', 'Reason', 'Months', 'Inserted', 'Updated', 'Latest as of'],
                $rows,
            );
        }

        return $failed ? self::FAILURE : self::SUCCESS;
    }

    /**
     * @return list<string>|null
     */
    private function resources(): ?array
    {
        $resource = $this->argument('resource');

        if ($resource === null) {
            return AlphaVantageResource::all();
        }

        if (! AlphaVantageResource::exists($resource)) {
            $this->error(
                "Unknown resource '{$resource}'. Known: ".implode(', ', AlphaVantageResource::all())
            );

            return null;
        }

        return [$resource];
    }
}

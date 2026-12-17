<?php

namespace App\Console\Commands\Quotes;

use App\Exceptions\AlphaVantageException;
use App\Services\Quotes\AlphaVantageResource;
use App\Services\Quotes\MonthlyQuoteSync;
use Illuminate\Console\Command;
use InvalidArgumentException;

class ImportMonthlyQuotes extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'quotes:import-monthly
                            {resource? : Resource to import (btc, voo). Defaults to all.}
                            {--file= : JSON payload to import instead of the committed fixture.}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Import a saved AlphaVantage monthly payload into the database without calling the API.';

    /**
     * Execute the console command.
     */
    public function handle(MonthlyQuoteSync $sync): int
    {
        $resources = $this->resources();
        $file = $this->option('file');

        if ($resources === null) {
            return self::FAILURE;
        }

        if ($file !== null && count($resources) > 1) {
            $this->error('Pass a resource when using --file, e.g. quotes:import-monthly btc --file=/path/to.json');

            return self::FAILURE;
        }

        $rows = [];
        $failed = false;

        foreach ($resources as $resource) {
            $path = $file ?? AlphaVantageResource::fixturePath($resource);

            try {
                $result = $sync->importFile($resource, $path);
            } catch (AlphaVantageException|InvalidArgumentException $e) {
                $this->error($e->getMessage());
                $failed = true;

                continue;
            }

            $rows[] = [
                AlphaVantageResource::label($resource),
                $result['months'],
                $result['inserted'],
                $result['updated'],
                $result['latest_as_of_date'] ?? '-',
            ];
        }

        if ($rows !== []) {
            $this->table(
                ['Resource', 'Months', 'Inserted', 'Updated', 'Latest as of'],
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

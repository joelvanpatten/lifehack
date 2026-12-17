<?php

namespace App\Console\Commands\Quotes;

use App\Models\Sp500Quote;
use App\Services\Quotes\AlphaVantageResource;
use App\Services\Quotes\FmpQuoteProvider;
use Illuminate\Console\Command;

class GetSp500Quote extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'quotes:get-sp500';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Get the current S&P 500 Index quote from FMP';

    /**
     * Execute the console command.
     */
    public function handle(FmpQuoteProvider $fmpQuoteProvider): int
    {
        $quoteData = $fmpQuoteProvider->getQuoteData('^GSPC');

        if (! $quoteData) {
            $this->error('Failed to retrieve S&P 500 quote.');

            return self::FAILURE;
        }

        $quoteDate = now()->toDateString();
        $existing = Sp500Quote::query()->where('quote_date', $quoteDate)->first();

        // A stored month-end close is the value the ratio series relies on.
        if ($existing?->source === AlphaVantageResource::SOURCE) {
            $this->info("Monthly close for {$quoteDate} is already stored; leaving it untouched.");

            return self::SUCCESS;
        }

        Sp500Quote::updateOrCreate(
            ['quote_date' => $quoteDate],
            [
                'open' => $quoteData['open'] ?? 0,
                'high' => $quoteData['high'] ?? 0,
                'low' => $quoteData['low'] ?? 0,
                'close' => $quoteData['price'] ?? 0,
                'volume' => $quoteData['volume'] ?? 0,
                'source' => 'fmp_daily',
                'as_of_date' => $quoteDate,
                'fetched_at' => now(),
            ]
        );

        $this->info('S&P 500 Index: Open $'.$quoteData['open'].', High $'.$quoteData['high'].', Low $'.$quoteData['low'].', Close $'.$quoteData['price'].', Volume '.$quoteData['volume']);

        return self::SUCCESS;
    }
}

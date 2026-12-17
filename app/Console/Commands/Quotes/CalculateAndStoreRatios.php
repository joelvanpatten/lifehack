<?php

namespace App\Console\Commands\Quotes;

use App\Models\BtcQuote;
use App\Models\QuoteRatio;
use App\Models\Sp500Quote;
use App\Services\Quotes\AlphaVantageResource;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

class CalculateAndStoreRatios extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'quotes:calculate-and-store-ratios';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Calculate and store monthly Bitcoin to S&P 500 ratios.';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Calculating and storing monthly BTC to S&P 500 ratios...');

        // Match on the calendar month rather than the exact date: the stored
        // series is normalized to month-end, but a provider's observation date
        // (the last trading day) can still differ between assets.
        $btcMonthlyCloses = BtcQuote::query()
            ->where('source', AlphaVantageResource::SOURCE)
            ->orderBy('quote_date')
            ->get()
            ->keyBy(fn (BtcQuote $quote) => Carbon::parse($quote->quote_date)->format('Y-m'));

        $sp500MonthlyCloses = Sp500Quote::query()
            ->where('source', AlphaVantageResource::SOURCE)
            ->orderBy('quote_date')
            ->get()
            ->keyBy(fn (Sp500Quote $quote) => Carbon::parse($quote->quote_date)->format('Y-m'));

        $processedCount = 0;

        foreach ($btcMonthlyCloses as $month => $btcQuote) {
            if (! $sp500MonthlyCloses->has($month)) {
                $this->warn("No matching S&P 500 quote for {$month}. Skipping ratio calculation.");

                continue;
            }

            $sp500Quote = $sp500MonthlyCloses[$month];

            $btcClose = (float) $btcQuote->close;
            $sp500Close = (float) $sp500Quote->close;

            if ($sp500Close <= 0) {
                $this->warn("S&P 500 close price is zero for {$month}. Skipping ratio calculation.");

                continue;
            }

            $quoteDate = Carbon::parse($btcQuote->quote_date)->endOfMonth()->toDateString();
            $btcToSp500Ratio = round($btcClose / $sp500Close, 2);

            QuoteRatio::updateOrCreate(
                ['quote_date' => $quoteDate],
                [
                    'btc_to_sp500' => $btcToSp500Ratio,
                    // Gold ratios are not part of the monthly series yet.
                    'btc_to_gold' => 0,
                    'gold_to_sp500' => 0,
                ]
            );

            $this->info("Stored ratio for {$quoteDate}: BTC/SP500 = {$btcToSp500Ratio}:1");
            $processedCount++;
        }

        if ($processedCount > 0) {
            $this->info("Successfully calculated and stored {$processedCount} monthly BTC to S&P 500 ratios!");
        } else {
            $this->warn('No ratios were calculated. Ensure data exists for both BTC and S&P 500 for common months.');
        }
    }
}

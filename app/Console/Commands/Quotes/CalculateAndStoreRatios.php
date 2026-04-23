<?php

namespace App\Console\Commands\Quotes;

use App\Models\BtcQuote;
use App\Models\Sp500Quote;
use App\Models\QuoteRatio;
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

        // Fetch all Bitcoin and S&P 500 quotes
        $btcQuotes = BtcQuote::orderBy('quote_date')->get();
        $sp500Quotes = Sp500Quote::orderBy('quote_date')->get();

        // Group quotes by year and month to get the last closing price for each month
        $btcMonthlyCloses = $btcQuotes->groupBy(function ($date) {
            return Carbon::parse($date->quote_date)->format('Y-m');
        })->map(function ($monthlyQuotes) {
            return $monthlyQuotes->sortByDesc('quote_date')->first();
        })->keyBy(function ($quote) {
            return Carbon::parse($quote->quote_date)->format('Y-m-d'); // Use actual end-of-month date for ratio
        });

        $sp500MonthlyCloses = $sp500Quotes->groupBy(function ($date) {
            return Carbon::parse($date->quote_date)->format('Y-m');
        })->map(function ($monthlyQuotes) {
            return $monthlyQuotes->sortByDesc('quote_date')->first();
        })->keyBy(function ($quote) {
            return Carbon::parse($quote->quote_date)->format('Y-m-d'); // Use actual end-of-month date for ratio
        });

        $processedCount = 0;
        foreach ($btcMonthlyCloses as $date => $btcQuote) {
            if ($sp500MonthlyCloses->has($date)) {
                $sp500Quote = $sp500MonthlyCloses[$date];

                $btcClose = $btcQuote->close;
                $sp500Close = $sp500Quote->close; // Sp500Quote also has a 'close' column after migration

                if ($sp500Close > 0) {
                    $btcToSp500Ratio = round($btcClose / $sp500Close, 2);

                    // Store the ratio
                    QuoteRatio::updateOrCreate(
                        ['quote_date' => $date],
                        [
                            'btc_to_sp500' => $btcToSp500Ratio,
                            // Set other ratios to 0 or null if not applicable
                            'btc_to_gold' => 0, // Placeholder as we're not calculating gold ratios for now
                            'gold_to_sp500' => 0, // Placeholder as we're not calculating gold ratios for now
                        ]
                    );
                    $this->info("Stored ratio for {$date}: BTC/SP500 = {$btcToSp500Ratio}:1");
                    $processedCount++;
                } else {
                    $this->warn("S&P 500 close price is zero for {$date}. Skipping ratio calculation.");
                }
            } else {
                $this->warn("No matching S&P 500 quote for {$date}. Skipping ratio calculation.");
            }
        }

        if ($processedCount > 0) {
            $this->info("Successfully calculated and stored {$processedCount} monthly BTC to S&P 500 ratios!");
        } else {
            $this->warn("No ratios were calculated. Ensure data exists for both BTC and S&P 500 for common months.");
        }
    }
}

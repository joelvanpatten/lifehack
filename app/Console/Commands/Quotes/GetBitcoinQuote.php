<?php

namespace App\Console\Commands\Quotes;

use App\Models\BtcQuote;
use App\Services\Quotes\AlphaVantageResource;
use App\Services\Quotes\FinnhubQuoteProvider;
use Illuminate\Console\Command;

class GetBitcoinQuote extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'quotes:get-bitcoin';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Get the current Bitcoin price from Finnhub';

    /**
     * Execute the console command.
     */
    public function handle(FinnhubQuoteProvider $finnhubQuoteProvider): int
    {
        $bitcoinPrice = $finnhubQuoteProvider->getQuote('BINANCE:BTCUSDT');

        if ($bitcoinPrice === null) {
            $this->error('Failed to retrieve the Bitcoin quote.');

            return self::FAILURE;
        }

        // Although we may have open, high, low, and close, the close is the daily "price".
        //  If using Finnhub, it will give us the previous close (meaning yesterdays close price).
        $yesterday = now()->subDay()->toDateString();

        $existing = BtcQuote::query()->where('quote_date', $yesterday)->first();

        // A stored month-end close is the value the ratio series relies on.
        if ($existing?->source === AlphaVantageResource::SOURCE) {
            $this->info("Monthly close for {$yesterday} is already stored; leaving it untouched.");

            return self::SUCCESS;
        }

        BtcQuote::updateOrCreate(
            ['quote_date' => $yesterday],
            [
                'close' => $bitcoinPrice,
                'source' => 'finnhub_daily',
                'as_of_date' => $yesterday,
                'fetched_at' => now(),
            ]
        );

        $this->info('Bitcoin Price: $'.$bitcoinPrice);

        return self::SUCCESS;
    }
}

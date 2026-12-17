<?php

namespace App\Http\Controllers;

use App\Models\BtcQuote;
use App\Models\QuoteRatio;
use App\Models\Sp500Quote;
use App\Models\XauQuote;
use App\Services\Quotes\AlphaVantageResource;
use App\Services\Quotes\MonthlyQuoteSync;
use Illuminate\Support\Carbon;
use Inertia\Inertia;

class TestController extends Controller
{
    public function financialDashboard(MonthlyQuoteSync $monthlyQuoteSync)
    {
        $series = fn (string $resource) => $monthlyQuoteSync->series($resource)
            ->map(fn ($quote) => [
                'quote_date' => $quote->quote_date->toDateString(),
                'as_of_date' => $quote->as_of_date?->toDateString(),
                'close' => (float) $quote->close,
            ])
            ->values();

        return Inertia::render('FinancialDashboard', [
            // Everything on this page comes from the database. Monthly closes
            // are refreshed by `quotes:sync-monthly`, never by a page load.
            'btcSeries' => $series(AlphaVantageResource::BTC),
            'vooSeries' => $series(AlphaVantageResource::VOO),
            'ratios' => QuoteRatio::query()
                ->orderBy('quote_date')
                ->get(['quote_date', 'btc_to_sp500'])
                ->map(fn (QuoteRatio $ratio) => [
                    'quote_date' => Carbon::parse($ratio->quote_date)->toDateString(),
                    'btc_to_sp500' => (float) $ratio->btc_to_sp500,
                ])
                ->values(),
            'lastSyncedAt' => [
                'btc' => $monthlyQuoteSync->lastSyncedAt(AlphaVantageResource::BTC)?->toDateTimeString(),
                'voo' => $monthlyQuoteSync->lastSyncedAt(AlphaVantageResource::VOO)?->toDateTimeString(),
            ],
        ]);
    }

    public function test()
    {
        $latestBtcQuote = BtcQuote::latest()->first();
        $latestXauQuote = XauQuote::latest()->first();
        $latestSp500Quote = Sp500Quote::latest()->first();
        $latestRatios = QuoteRatio::latest()->first();
        $averageBtcToSp500Ratio = QuoteRatio::avg('btc_to_sp500');

        return Inertia::render('FinnTest', [
            'btcQuote' => $latestBtcQuote,
            'xauQuote' => $latestXauQuote,
            'sp500Quote' => $latestSp500Quote,
            'ratios' => $latestRatios,
            'averageBtcToSp500Ratio' => round($averageBtcToSp500Ratio, 2),
        ]);
        // return redirect()->route('dashboard')
        //     ->with('success', 'This is a success message!')
        //     ->with('info', 'This is an info message!')
        //     ->with('warning', 'This is a warning message!')
        //     ->with('error', 'This is an error message!');
    }

    public function testSuccess()
    {
        return redirect()->route('dashboard')
            ->with('success', 'Operation completed successfully!');
    }

    public function testError()
    {
        return redirect()->route('dashboard')
            ->with('error', 'Something went wrong! Please try again.');
    }

    public function testInfo()
    {
        return redirect()->route('dashboard')
            ->with('info', 'Here is some useful information for you.');
    }

    public function testWarning()
    {
        return redirect()->route('dashboard')
            ->with('warning', 'Please be careful with this action.');
    }
}

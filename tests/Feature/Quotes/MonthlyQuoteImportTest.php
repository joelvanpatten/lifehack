<?php

use App\Models\BtcQuote;
use App\Models\Sp500Quote;
use App\Services\Quotes\AlphaVantageResource;
use App\Services\Quotes\MonthlyQuoteMapper;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;

require_once __DIR__.'/fixtures.php';

uses(RefreshDatabase::class);

test('the mapper normalizes provider dates to calendar month-end and keeps the observation date', function () {
    $rows = (new MonthlyQuoteMapper)->map(monthlySeriesFixture(AlphaVantageResource::VOO));

    $november = collect($rows)->firstWhere('as_of_date', '2025-11-28');

    expect($november)->not->toBeNull()
        ->and($november['quote_date'])->toBe('2025-11-30')
        ->and($november['close'])->toBe('628.4100')
        ->and($november['source'])->toBe(AlphaVantageResource::SOURCE);

    $btc = collect((new MonthlyQuoteMapper)->map(monthlySeriesFixture(AlphaVantageResource::BTC)))
        ->firstWhere('as_of_date', '2026-10-02');

    expect($btc['quote_date'])->toBe('2026-10-31')
        ->and($btc['close'])->toBe('84731.81000000');
});

test('the mapper preserves large volumes and sub-dollar prices', function () {
    $rows = (new MonthlyQuoteMapper)->map(monthlySeriesFixture(AlphaVantageResource::BTC));

    $april2024 = collect($rows)->firstWhere('quote_date', '2024-04-30');
    $august2010 = collect($rows)->firstWhere('quote_date', '2010-08-31');

    expect($april2024['volume'])->toBe('3792225224524.48193359')
        ->and($august2010['close'])->toBe('0.06000000');
});

test('importing both fixtures populates every month without calling the API', function () {
    Http::preventStrayRequests();

    $this->artisan('quotes:import-monthly')->assertSuccessful();

    expect(BtcQuote::where('source', AlphaVantageResource::SOURCE)->count())->toBe(195)
        ->and(Sp500Quote::where('source', AlphaVantageResource::SOURCE)->count())->toBe(186);

    $btc = BtcQuote::where('quote_date', '2024-04-30')->firstOrFail();

    expect((float) $btc->volume)->toBe(3792225224524.48193359)
        ->and($btc->as_of_date->toDateString())->toBe('2024-04-30');
});

test('importing a fixture moves an existing in-month row instead of duplicating the month', function () {
    Sp500Quote::create([
        'open' => 600,
        'high' => 630,
        'low' => 600,
        'close' => 628.41,
        'volume' => 152401693,
        'quote_date' => '2025-11-28',
    ]);

    $this->artisan('quotes:import-monthly', ['resource' => AlphaVantageResource::VOO])
        ->assertSuccessful();

    $november = Sp500Quote::where('quote_date', '2025-11-30')->firstOrFail();

    expect(Sp500Quote::where('quote_date', '2025-11-28')->exists())->toBeFalse()
        ->and($november->as_of_date->toDateString())->toBe('2025-11-28')
        ->and($november->source)->toBe(AlphaVantageResource::SOURCE)
        ->and(Sp500Quote::count())->toBe(186);
});

test('importing the same fixture twice updates in place', function () {
    $this->artisan('quotes:import-monthly', ['resource' => AlphaVantageResource::BTC])
        ->assertSuccessful();

    $this->artisan('quotes:import-monthly', ['resource' => AlphaVantageResource::BTC])
        ->assertSuccessful();

    expect(BtcQuote::where('source', AlphaVantageResource::SOURCE)->count())->toBe(195);
});

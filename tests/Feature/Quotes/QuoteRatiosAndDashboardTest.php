<?php

use App\Models\BtcQuote;
use App\Models\QuoteRatio;
use App\Models\Sp500Quote;
use App\Models\User;
use App\Services\Quotes\AlphaVantageResource;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

test('ratios match bitcoin and VOO on the calendar month, not the exact date', function () {
    BtcQuote::create([
        'close' => 90000,
        'quote_date' => '2025-11-30',
        'source' => AlphaVantageResource::SOURCE,
        'as_of_date' => '2025-11-30',
    ]);

    // Observation date from the provider, before normalization.
    Sp500Quote::create([
        'open' => 600,
        'high' => 630,
        'low' => 600,
        'close' => 600,
        'volume' => 152401693,
        'quote_date' => '2025-11-28',
        'source' => AlphaVantageResource::SOURCE,
        'as_of_date' => '2025-11-28',
    ]);

    $this->artisan('quotes:calculate-and-store-ratios')->assertSuccessful();

    $ratio = QuoteRatio::firstOrFail();

    expect($ratio->quote_date)->toBe('2025-11-30')
        ->and((float) $ratio->btc_to_sp500)->toBe(150.0);
});

test('the dashboard renders stored monthly data without calling any API', function () {
    config(['inertia.testing.ensure_pages_exist' => false]);
    $this->withoutVite();

    Http::preventStrayRequests();

    $this->travelTo('2026-10-28 12:00:00');

    $user = User::factory()->create();

    BtcQuote::create([
        'close' => 84731.81,
        'quote_date' => '2026-10-31',
        'source' => AlphaVantageResource::SOURCE,
        'as_of_date' => '2026-10-02',
        'fetched_at' => now(),
    ]);

    Sp500Quote::create([
        'open' => 624.185,
        'high' => 633.34,
        'low' => 609.2,
        'close' => 612.5,
        'volume' => 114552932,
        'quote_date' => '2026-03-31',
        'source' => AlphaVantageResource::SOURCE,
        'as_of_date' => '2026-03-12',
        'fetched_at' => now(),
    ]);

    QuoteRatio::create([
        'quote_date' => '2026-03-31',
        'btc_to_sp500' => 111.38,
        'btc_to_gold' => 0,
        'gold_to_sp500' => 0,
    ]);

    $this->actingAs($user)
        ->get('/fin-dashboard')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('FinancialDashboard')
            ->has('btcSeries', 1)
            ->where('btcSeries.0.quote_date', '2026-10-31')
            ->where('btcSeries.0.as_of_date', '2026-10-02')
            ->has('vooSeries', 1)
            ->where('vooSeries.0.as_of_date', '2026-03-12')
            ->has('ratios', 1)
            ->where('ratios.0.btc_to_sp500', 111.38)
            ->where('lastSyncedAt.btc', '2026-10-28 12:00:00')
            ->where('lastSyncedAt.voo', '2026-10-28 12:00:00')
        );

    Http::assertNothingSent();
});

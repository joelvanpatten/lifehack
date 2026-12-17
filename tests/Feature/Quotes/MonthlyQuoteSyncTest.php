<?php

use App\Exceptions\AlphaVantageException;
use App\Models\BtcQuote;
use App\Services\Quotes\AlphaVantageResource;
use App\Services\Quotes\MonthlyQuoteSync;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;

require_once __DIR__.'/fixtures.php';

uses(RefreshDatabase::class);

test('sync stores the series, then throttles repeat calls for 24 hours', function () {
    $this->travelTo('2026-12-01 01:00:00');

    Http::fake([
        '*' => Http::response(monthlyPayloadFixture(AlphaVantageResource::BTC), 200),
    ]);

    $sync = app(MonthlyQuoteSync::class);

    $first = $sync->sync(AlphaVantageResource::BTC, force: true);

    expect($first['status'])->toBe('synced')
        ->and($first['inserted'])->toBe(195)
        ->and($first['latest_as_of_date'])->toBe('2026-10-02');

    Http::assertSentCount(1);

    $second = $sync->sync(AlphaVantageResource::BTC);

    expect($second['status'])->toBe('skipped')
        ->and($second['reason'])->toBe('throttled');

    Http::assertSentCount(1);

    $forced = $sync->sync(AlphaVantageResource::BTC, force: true);

    expect($forced['status'])->toBe('synced')
        ->and($forced['updated'])->toBe(195);

    Http::assertSentCount(2);
});

test('a sync with fresh data is skipped without any request', function () {
    $this->travelTo('2026-10-15 12:00:00');

    Http::preventStrayRequests();

    BtcQuote::create([
        'close' => 90000,
        'quote_date' => '2026-10-31',
        'source' => AlphaVantageResource::SOURCE,
        'as_of_date' => '2026-10-02',
        'fetched_at' => now(),
    ]);

    $result = app(MonthlyQuoteSync::class)->sync(AlphaVantageResource::BTC);

    expect($result['status'])->toBe('skipped')
        ->and($result['reason'])->toBe('fresh');
});

test('a rate limit notice leaves the stored series untouched', function () {
    Http::fake([
        '*' => Http::response([
            'Information' => 'Thank you for using Alpha Vantage! Our standard API rate limit is 25 requests per day.',
        ], 200),
    ]);

    expect(fn () => app(MonthlyQuoteSync::class)->sync(AlphaVantageResource::BTC, force: true))
        ->toThrow(AlphaVantageException::class);

    expect(BtcQuote::count())->toBe(0);
});

test('a response without the expected series is rejected', function () {
    Http::fake([
        '*' => Http::response(['Meta Data' => ['1. Information' => 'Monthly Prices']], 200),
    ]);

    expect(fn () => app(MonthlyQuoteSync::class)->sync(AlphaVantageResource::BTC, force: true))
        ->toThrow(AlphaVantageException::class);

    expect(BtcQuote::count())->toBe(0);
});

test('staleness tracks the observation date and how long ago the series was fetched', function () {
    $sync = app(MonthlyQuoteSync::class);

    $this->travelTo('2026-10-15 12:00:00');
    expect($sync->needsSync(AlphaVantageResource::BTC))->toBeTrue();

    BtcQuote::create([
        'close' => 90000,
        'quote_date' => '2026-10-31',
        'source' => AlphaVantageResource::SOURCE,
        'as_of_date' => '2026-10-02',
        'fetched_at' => now(),
    ]);

    // Current month observed, fetched moments ago.
    expect($sync->needsSync(AlphaVantageResource::BTC))->toBeFalse();

    // Same data, but a completed month is now missing from the series.
    $this->travelTo('2026-11-05 12:00:00');
    expect($sync->needsSync(AlphaVantageResource::BTC))->toBeTrue();

    // A week-old observation of the in-progress month is refreshed too.
    $this->travelTo('2026-10-15 12:00:00');
    BtcQuote::query()->update(['fetched_at' => now()->subDays(8)]);
    expect($sync->needsSync(AlphaVantageResource::BTC))->toBeTrue();
});

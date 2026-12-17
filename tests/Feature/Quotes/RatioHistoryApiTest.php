<?php

use App\Models\QuoteRatio;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

test('the ratio graph page renders', function () {
    config(['inertia.testing.ensure_pages_exist' => false]);
    $this->withoutVite();

    $user = User::factory()->create();

    $this->actingAs($user)
        ->get('/ratio-graph')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('RatioGraph'));
});

test('the ratio history endpoint returns the full stored series with a three month EMA', function () {
    foreach ([
        ['2025-09-30', 100],
        ['2025-10-31', 110],
        ['2025-11-30', 120],
        ['2025-12-31', 130],
    ] as [$date, $ratio]) {
        QuoteRatio::create([
            'quote_date' => $date,
            'btc_to_sp500' => $ratio,
            'btc_to_gold' => 0,
            'gold_to_sp500' => 0,
        ]);
    }

    $user = User::factory()->create();

    $this->actingAs($user, 'sanctum')
        ->getJson('/api/ratio-history')
        ->assertOk()
        ->assertJsonCount(4, 'ratios')
        ->assertJsonPath('ratios.0.quote_date', '2025-09-30')
        ->assertJsonPath('ratios.0.ema_90_day', null)
        ->assertJsonPath('ratios.1.ema_90_day', null)
        ->assertJsonPath('ratios.2.ema_90_day', fn ($value) => (float) $value === 110.0)
        ->assertJsonPath('ratios.3.ema_90_day', fn ($value) => (float) $value === 120.0)
        ->assertJsonPath('ratios.3.btc_to_sp500', fn ($value) => (float) $value === 130.0)
        ->assertJsonPath('historicalAverage', fn ($value) => (float) $value === 115.0);
});

test('guests cannot read the ratio history endpoint', function () {
    $this->getJson('/api/ratio-history')->assertUnauthorized();
});

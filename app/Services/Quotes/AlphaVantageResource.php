<?php

namespace App\Services\Quotes;

use App\Models\BtcQuote;
use App\Models\Sp500Quote;
use InvalidArgumentException;

/**
 * Configuration for the AlphaVantage monthly series we ingest.
 *
 * Every resource is a single asset stored in a single table, so the resource
 * name is enough to resolve the endpoint, the payload shape and the target
 * model.
 */
final class AlphaVantageResource
{
    public const BTC = 'btc';

    public const VOO = 'voo';

    /** Value stored in the `source` column for every row we ingest. */
    public const SOURCE = 'alphavantage_monthly';

    private const DEFINITIONS = [
        self::BTC => [
            'label' => 'Bitcoin (BTC/USD)',
            'function' => 'DIGITAL_CURRENCY_MONTHLY',
            'params' => ['symbol' => 'BTC', 'market' => 'USD'],
            'response_key' => 'Time Series (Digital Currency Monthly)',
            'model' => BtcQuote::class,
            'fixture' => 'database/data/alphavantage_monthly_BTC.json',
            // Existing BTC rows are daily quotes: keep them and add month-end rows.
            'adopt_existing_month_rows' => false,
        ],
        self::VOO => [
            'label' => 'Vanguard S&P 500 ETF (VOO)',
            'function' => 'TIME_SERIES_MONTHLY',
            'params' => ['symbol' => 'VOO'],
            'response_key' => 'Monthly Time Series',
            'model' => Sp500Quote::class,
            'fixture' => 'database/data/alphavantage_monthly_VOO.json',
            // Existing VOO rows are themselves monthly quotes keyed by the last
            // trading day: move them to the month-end bucket instead of
            // duplicating them.
            'adopt_existing_month_rows' => true,
        ],
    ];

    /**
     * @return list<string>
     */
    public static function all(): array
    {
        return array_keys(self::DEFINITIONS);
    }

    public static function exists(string $resource): bool
    {
        return isset(self::DEFINITIONS[$resource]);
    }

    /**
     * @return array<string, mixed>
     */
    public static function definition(string $resource): array
    {
        if (! self::exists($resource)) {
            throw new InvalidArgumentException(
                "Unknown monthly quote resource '{$resource}'. Known: ".implode(', ', self::all())
            );
        }

        return self::DEFINITIONS[$resource];
    }

    public static function label(string $resource): string
    {
        return self::definition($resource)['label'];
    }

    public static function function(string $resource): string
    {
        return self::definition($resource)['function'];
    }

    /**
     * @return array<string, string>
     */
    public static function params(string $resource): array
    {
        return self::definition($resource)['params'];
    }

    public static function responseKey(string $resource): string
    {
        return self::definition($resource)['response_key'];
    }

    /**
     * @return class-string<\Illuminate\Database\Eloquent\Model>
     */
    public static function modelClass(string $resource): string
    {
        return self::definition($resource)['model'];
    }

    public static function fixturePath(string $resource): string
    {
        return base_path(self::definition($resource)['fixture']);
    }

    public static function adoptsExistingMonthRows(string $resource): bool
    {
        return self::definition($resource)['adopt_existing_month_rows'];
    }
}

<?php

namespace App\Services\Quotes;

use Carbon\CarbonImmutable;

/**
 * Converts an AlphaVantage monthly payload into normalized quote rows.
 *
 * AlphaVantage keys each row by the date of the observation: the last trading
 * day for equities, the last calendar day for crypto, and the current day for
 * an in-progress month. We bucket every row into its calendar month-end so a
 * month can be upserted exactly once, while `as_of_date` keeps the provider's
 * original date.
 */
class MonthlyQuoteMapper
{
    /**
     * @param  array<string, array<string, string>>  $series  AlphaVantage's date-keyed series payload.
     * @return list<array<string, string|null>> Rows sorted oldest first, numeric values kept as strings.
     */
    public function map(array $series): array
    {
        $rows = [];

        foreach ($series as $asOf => $values) {
            if (! is_array($values)) {
                continue;
            }

            $asOfDate = CarbonImmutable::parse($asOf)->toDateString();
            $quoteDate = CarbonImmutable::parse($asOf)->endOfMonth()->toDateString();

            $rows[] = [
                'quote_date' => $quoteDate,
                'as_of_date' => $asOfDate,
                'source' => AlphaVantageResource::SOURCE,
                'open' => $this->value($values, '1. open'),
                'high' => $this->value($values, '2. high'),
                'low' => $this->value($values, '3. low'),
                'close' => $this->value($values, '4. close'),
                'volume' => $this->value($values, '5. volume'),
            ];
        }

        usort($rows, fn (array $a, array $b) => $a['quote_date'] <=> $b['quote_date']);

        return $rows;
    }

    /**
     * @param  array<string, string>  $values
     */
    private function value(array $values, string $key): ?string
    {
        return isset($values[$key]) && $values[$key] !== '' ? (string) $values[$key] : null;
    }
}

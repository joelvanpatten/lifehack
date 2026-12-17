<?php

namespace App\Services\Quotes;

use App\Exceptions\AlphaVantageException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class AlphaVantageQuoteProvider implements QuoteProviderInterface
{
    protected string $apiKey;

    protected string $baseUrl = 'https://www.alphavantage.co/query';

    public function __construct()
    {
        $this->apiKey = config('services.alphavantage.api_key');
    }

    /**
     * Fetch a complete monthly series, keyed by the provider's observation date.
     *
     * Unlike the legacy helpers this method reports failures by throwing, so the
     * sync service can distinguish "the API said no" from "the API said this is
     * the data" and never mistake a rate-limit notice for an empty series.
     *
     * @return array<string, array<string, string>>
     *
     * @throws AlphaVantageException
     */
    public function getMonthlySeries(string $resource): array
    {
        $params = array_merge([
            'function' => AlphaVantageResource::function($resource),
            'apikey' => $this->apiKey,
        ], AlphaVantageResource::params($resource));

        try {
            $response = Http::timeout(30)->get($this->baseUrl, $params);
        } catch (Throwable $e) {
            throw new AlphaVantageException(
                "AlphaVantage request for {$resource} failed: {$e->getMessage()}",
                previous: $e,
            );
        }

        if ($response->failed()) {
            throw new AlphaVantageException(
                "AlphaVantage returned HTTP {$response->status()} for {$resource}."
            );
        }

        $payload = $response->json();

        if (! is_array($payload)) {
            throw new AlphaVantageException(
                "AlphaVantage returned an empty or non-JSON response for {$resource}."
            );
        }

        if (isset($payload['Error Message'])) {
            throw new AlphaVantageException(
                "AlphaVantage error for {$resource}: {$payload['Error Message']}"
            );
        }

        // Rate limits arrive as 200 responses with an `Information` or `Note`
        // key. Treat any of them as a failure so we never write partial data.
        foreach (['Information', 'Note'] as $noticeKey) {
            if (isset($payload[$noticeKey])) {
                throw new AlphaVantageException(
                    "AlphaVantage notice for {$resource}: {$payload[$noticeKey]}"
                );
            }
        }

        $seriesKey = AlphaVantageResource::responseKey($resource);

        if (! isset($payload[$seriesKey]) || ! is_array($payload[$seriesKey])) {
            throw new AlphaVantageException(
                "AlphaVantage response for {$resource} is missing the '{$seriesKey}' series."
            );
        }

        return $payload[$seriesKey];
    }

    public function getMonthlyBtcQuote(string $symbol)
    {
        $function = 'DIGITAL_CURRENCY_MONTHLY'; // For real-time currency exchange rates
        $params = [
            'function' => $function,
            'symbol' => $symbol,
            'market' => 'USD',
            'apikey' => $this->apiKey,
        ];

        try {
            $response = Http::get($this->baseUrl, $params)->json();

            if (isset($response['Error Message'])) {
                Log::error("AlphaVantageQuoteProvider: API Error for {$symbol}. Message: {$response['Error Message']}");

                return null;
            }
            if (isset($response['Information']) && str_contains($response['Information'], 'API rate limit')) {
                Log::error("AlphaVantageQuoteProvider: API Error - RATE LIMIT EXCEEDED {$response['Information']}");

                return null;
            }

            // if (isset($response['Realtime Currency Exchange Rate'])) {
            //     return (float) $response['Realtime Currency Exchange Rate']['5. Exchange Rate'];
            // } elseif (isset($response['Global Quote'])) {
            //     return (float) $response['Global Quote']['05. price'];
            // }
            if (! empty($response)) {
                return $response;
            }

            Log::warning("AlphaVantageQuoteProvider: Unexpected response format for {$symbol}.", ['response' => $response]);

            return null;
        } catch (\Exception $e) {
            Log::error("AlphaVantageQuoteProvider: Failed to fetch quote for {$symbol}. Error: {$e->getMessage()}");

            return null;
        }

    }

    public function getQuote(string $symbol): ?float
    {
        // AlphaVantage typically uses different symbols for crypto vs stocks.
        // For crypto, it's usually `DIGITAL_CURRENCY_DAILY` or `DIGITAL_CURRENCY_INTRADAY`.
        // For stocks, it's `GLOBAL_QUOTE`.
        // We'll assume for now that if the symbol contains ':', it's a crypto pair (e.g., BTC:USD).
        // Otherwise, it's a stock symbol.

        if (str_contains($symbol, ':')) {
            [$fromCurrency, $toCurrency] = explode(':', $symbol);
            $function = 'CURRENCY_EXCHANGE_RATE'; // For real-time currency exchange rates
            $params = [
                'function' => $function,
                'from_currency' => $fromCurrency,
                'to_currency' => $toCurrency,
                'apikey' => $this->apiKey,
            ];
        } else {
            $function = 'GLOBAL_QUOTE';
            $params = [
                'function' => $function,
                'symbol' => $symbol,
                'apikey' => $this->apiKey,
            ];
        }

        try {
            $response = Http::get($this->baseUrl, $params)->json();

            if (isset($response['Error Message'])) {
                Log::error("AlphaVantageQuoteProvider: API Error for {$symbol}. Message: {$response['Error Message']}");

                return null;
            }
            if (isset($response['Information']) && str_contains($response['Information'], 'API rate limit')) {
                Log::error("AlphaVantageQuoteProvider: API Error - RATE LIMIT EXCEEDED {$response['Information']}");

                return null;
            }

            if (isset($response['Realtime Currency Exchange Rate'])) {
                return (float) $response['Realtime Currency Exchange Rate']['5. Exchange Rate'];
            } elseif (isset($response['Global Quote'])) {
                return (float) $response['Global Quote']['05. price'];
            }

            Log::warning("AlphaVantageQuoteProvider: Unexpected response format for {$symbol}.", ['response' => $response]);

            return null;
        } catch (\Exception $e) {
            Log::error("AlphaVantageQuoteProvider: Failed to fetch quote for {$symbol}. Error: {$e->getMessage()}");

            return null;
        }
    }
}

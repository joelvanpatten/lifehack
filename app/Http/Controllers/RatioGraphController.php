<?php

namespace App\Http\Controllers;

use App\Models\QuoteRatio;
use Illuminate\Http\Request;
use Inertia\Inertia;

class RatioGraphController extends Controller
{
    public function show()
    {
        return Inertia::render(
            'RatioGraph'
        );
    }

    public function getRatioHistory()
    {
        $ratios = QuoteRatio::orderBy('quote_date', 'asc')->get([
            'quote_date',
            'btc_to_sp500',
        ]);

        // The quotes are monthly so we use 3 as the period cuz 3 months = 90 days.
        $emaData = $this->calculateEma($ratios->pluck('btc_to_sp500')->toArray(), 3);

        $response = $ratios->map(function ($ratio, $index) use ($emaData) {
            $ratio->ema_90_day = $emaData[$index] ?? null;
            return $ratio;
        });

        $historicalAverage = $ratios->avg('btc_to_sp500');

        return response()->json([
            'ratios' => $response,
            'historicalAverage' => $historicalAverage
        ]);
    }

    /**
     * Calculates the Exponential Moving Average (EMA) for a given dataset.
     *
     * @param array<float> $data The array of numerical values.
     * @param int $period The EMA period (e.g., 90 for 90-day EMA).
     * @return array<float|null> An array of EMA values, with null for initial periods.
     */
    private function calculateEma(array $data, int $period): array
    {
        if (count($data) < $period) {
            return array_fill(0, count($data), null);
        }

        $ema = [];
        $smoothingFactor = 2 / ($period + 1);

        // Calculate initial SMA for the first 'period' values
        $initialSum = 0;
        for ($i = 0; $i < $period; $i++) {
            $initialSum += $data[$i];
        }
        $ema[$period - 1] = $initialSum / $period;

        // Calculate EMA for the rest of the data
        for ($i = $period; $i < count($data); $i++) {
            $ema[$i] = ($data[$i] - $ema[$i - 1]) * $smoothingFactor + $ema[$i - 1];
        }

        // Fill the beginning with nulls as EMA cannot be calculated without sufficient preceding data
        return array_merge(array_fill(0, $period - 1, null), $ema);
    }
}

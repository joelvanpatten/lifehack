<?php

namespace App\Http\Controllers;

use App\Services\Quotes\AlphaVantageQuoteProvider;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;

class AlphaVantageController extends Controller
{
    protected AlphaVantageQuoteProvider $alpha;

    public function __construct(AlphaVantageQuoteProvider $alpha)
    {
        $this->alpha = $alpha;
    }

    public function show()
    {
        // die("YA MUDDA");
        return Inertia::render(
            'AlphaVantageTest'
        );
    }
    
    public function test(?string $symbol = "BTC")
    {
        // Log::info("PRE - The symbol is $symbol");
        // $symbol ?? "BTC";

        // Log::info("POST - The symbol is $symbol");
        // die("Not yet crazy pants");

        return $this->alpha->getMonthlyBtcQuote($symbol);
        // die("YA MUDDA");
        // return Inertia::render(
            // 'AlphaVantageTest'
        // );
    }
}

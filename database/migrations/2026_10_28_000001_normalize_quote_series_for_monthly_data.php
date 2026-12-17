<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Prepare the quote tables for normalized month-end series.
     *
     * AlphaVantage returns volume values in the trillions and prices with up to
     * eight decimals, so the original precision was too small. We also keep
     * provenance (`source`), the date the provider actually keyed the row by
     * (`as_of_date`) and when we last wrote it (`fetched_at`).
     */
    public function up(): void
    {
        Schema::table('btc_quotes', function (Blueprint $table) {
            $table->decimal('open', 20, 8)->nullable()->change();
            $table->decimal('high', 20, 8)->nullable()->change();
            $table->decimal('low', 20, 8)->nullable()->change();
            $table->decimal('close', 20, 8)->change();
            $table->decimal('volume', 28, 8)->nullable()->change();

            $table->string('source', 32)->default('unknown')->after('quote_date');
            $table->date('as_of_date')->nullable()->after('source');
            $table->timestamp('fetched_at')->nullable()->after('as_of_date');
        });

        Schema::table('sp500_quotes', function (Blueprint $table) {
            $table->decimal('open', 20, 8)->change();
            $table->decimal('high', 20, 8)->change();
            $table->decimal('low', 20, 8)->change();
            $table->decimal('close', 20, 8)->change();

            $table->string('source', 32)->default('unknown')->after('quote_date');
            $table->date('as_of_date')->nullable()->after('source');
            $table->timestamp('fetched_at')->nullable()->after('as_of_date');
        });

        // The month-end upsert key must be unique. Existing rows are all
        // distinct, but fail loudly instead of silently losing data.
        $duplicates = DB::table('sp500_quotes')
            ->select('quote_date')
            ->groupBy('quote_date')
            ->havingRaw('count(*) > 1')
            ->pluck('quote_date');

        if ($duplicates->isNotEmpty()) {
            throw new RuntimeException(
                'sp500_quotes has duplicate quote_date values: '.$duplicates->implode(', ')
            );
        }

        Schema::table('sp500_quotes', function (Blueprint $table) {
            $table->unique('quote_date');
        });
    }

    public function down(): void
    {
        Schema::table('sp500_quotes', function (Blueprint $table) {
            $table->dropUnique(['quote_date']);
            $table->dropColumn(['source', 'as_of_date', 'fetched_at']);
            $table->decimal('open', 15, 2)->change();
            $table->decimal('high', 15, 2)->change();
            $table->decimal('low', 15, 2)->change();
            $table->decimal('close', 15, 2)->change();
        });

        Schema::table('btc_quotes', function (Blueprint $table) {
            $table->dropColumn(['source', 'as_of_date', 'fetched_at']);
            $table->decimal('open', 10, 2)->nullable()->change();
            $table->decimal('high', 10, 2)->nullable()->change();
            $table->decimal('low', 10, 2)->nullable()->change();
            $table->decimal('close', 10, 2)->change();
            $table->decimal('volume', 10, 2)->nullable()->change();
        });
    }
};

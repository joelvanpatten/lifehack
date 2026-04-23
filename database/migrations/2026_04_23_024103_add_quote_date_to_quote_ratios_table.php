<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('quote_ratios', function (Blueprint $table) {
            $table->date('quote_date')->nullable()->unique()->after('gold_to_sp500');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('quote_ratios', function (Blueprint $table) {
            $table->dropColumn('quote_date');
        });
    }
};

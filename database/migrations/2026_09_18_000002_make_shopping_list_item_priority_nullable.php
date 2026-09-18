<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('shopping_list_items', function (Blueprint $table) {
            $table->string('priority')->nullable()->default(null)->change();
        });
    }

    public function down(): void
    {
        DB::table('shopping_list_items')
            ->whereNull('priority')
            ->update(['priority' => 'medium']);

        Schema::table('shopping_list_items', function (Blueprint $table) {
            $table->string('priority')->default('medium')->change();
        });
    }
};

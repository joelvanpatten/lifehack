<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('shopping_list_items')
            ->orderBy('id')
            ->each(function (object $item) {
                DB::table('shopping_list_items')
                    ->where('id', $item->id)
                    ->update(['name' => $this->normalizeName($item->name)]);
            });

        Schema::table('shopping_list_items', function (Blueprint $table) {
            $table->unique(['shopping_list_id', 'name']);
        });
    }

    public function down(): void
    {
        Schema::table('shopping_list_items', function (Blueprint $table) {
            $table->dropUnique(['shopping_list_id', 'name']);
        });
    }

    private function normalizeName(string $name): string
    {
        return mb_strtolower((string) preg_replace('/\s+/u', ' ', trim($name)));
    }
};

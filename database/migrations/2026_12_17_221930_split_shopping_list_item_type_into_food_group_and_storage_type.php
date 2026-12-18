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
            $table->string('food_group')->nullable()->after('priority')->index();
            $table->string('storage_type')->nullable()->after('food_group')->index();
        });

        DB::table('shopping_list_items')
            ->where('shopping_list_item_type', 'Protein')
            ->update([
                'food_group' => 'protein',
                'storage_type' => 'perishable',
            ]);

        DB::table('shopping_list_items')
            ->where('shopping_list_item_type', 'Veggie')
            ->update([
                'food_group' => 'veggie',
                'storage_type' => 'perishable',
            ]);

        DB::table('shopping_list_items')
            ->where('shopping_list_item_type', 'Pantry')
            ->update([
                'food_group' => null,
                'storage_type' => 'shelf_stable',
            ]);

        Schema::table('shopping_list_items', function (Blueprint $table) {
            $table->dropColumn('shopping_list_item_type');
        });
    }

    public function down(): void
    {
        Schema::table('shopping_list_items', function (Blueprint $table) {
            $table->string('shopping_list_item_type')->nullable()->after('priority')->index();
        });

        DB::table('shopping_list_items')
            ->where('food_group', 'protein')
            ->update(['shopping_list_item_type' => 'Protein']);

        DB::table('shopping_list_items')
            ->where('food_group', 'veggie')
            ->update(['shopping_list_item_type' => 'Veggie']);

        DB::table('shopping_list_items')
            ->whereNull('food_group')
            ->where('storage_type', 'shelf_stable')
            ->update(['shopping_list_item_type' => 'Pantry']);

        Schema::table('shopping_list_items', function (Blueprint $table) {
            $table->dropColumn(['food_group', 'storage_type']);
        });
    }
};

<?php

use App\Models\User;
use Database\Seeders\DemoUserSeeder;
use Database\Seeders\GrocerySeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('grocery seeder creates starter vendors and demo shopping items', function () {
    $this->seed(RolesAndPermissionsSeeder::class);
    $this->seed(DemoUserSeeder::class);
    $this->seed(GrocerySeeder::class);

    $customer = User::where('email', 'customer@example.com')->firstOrFail();
    $list = $customer->activeShoppingList()->with('items.vendor')->firstOrFail();

    $this->assertDatabaseHas('vendors', [
        'name' => 'Costco',
        'slug' => 'costco',
    ]);

    $this->assertDatabaseHas('vendors', [
        'name' => 'Nugget Market',
        'slug' => 'nugget-market-west-sacramento',
        'location_name' => 'West Sacramento',
    ]);

    expect($list->items)->toHaveCount(9);

    $milk = $list->items->firstWhere('name', 'milk');
    expect($milk->vendor->slug)->toBe('costco');
    expect($milk->priority)->toBe('medium');
    expect($milk->food_group)->toBe('dairy');
    expect($milk->storage_type)->toBe('perishable');

    expect($list->items->pluck('name')->all())->toContain(
        'brown sugar',
        'hamburger buns',
        'tomatoes',
        'frozen tater tots',
        'flea medicine for the cat',
        'creamer',
        'heavy whipping cream',
        'pachamama coffee'
    );

    expect($list->items->firstWhere('name', 'pachamama coffee')->notes)->toBe('whole bean');
    expect($list->items->firstWhere('name', 'pachamama coffee')->food_group)->toBe('other');
    expect($list->items->firstWhere('name', 'pachamama coffee')->storage_type)->toBe('shelf_stable');
    expect($list->items->firstWhere('name', 'tomatoes')->food_group)->toBe('veggie');
    expect($list->items->firstWhere('name', 'tomatoes')->storage_type)->toBe('perishable');
});

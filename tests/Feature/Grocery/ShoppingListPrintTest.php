<?php

use App\Models\ShoppingList;
use App\Models\ShoppingListItem;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

beforeEach(function () {
    config(['inertia.testing.ensure_pages_exist' => false]);

    $this->withoutVite();
});

test('guests are redirected away from the print view', function () {
    $this->get('/shopping-list/print')->assertRedirect('/login');
});

test('print view groups open items by vendor and unassigned section', function () {
    $user = User::factory()->create();
    $costco = Vendor::create(['name' => 'Costco', 'slug' => 'costco', 'sort_order' => 10]);
    $nugget = Vendor::create(['name' => 'Nugget Market', 'slug' => 'nugget-market-west-sacramento', 'location_name' => 'West Sacramento', 'sort_order' => 20]);
    $list = ShoppingList::create(['user_id' => $user->id, 'name' => 'Household shopping list']);

    ShoppingListItem::create(['shopping_list_id' => $list->id, 'vendor_id' => $costco->id, 'name' => 'milk', 'priority' => 'high', 'food_group' => 'dairy', 'storage_type' => 'perishable', 'diet_macros' => ['high_fat', 'low_carb']]);
    ShoppingListItem::create(['shopping_list_id' => $list->id, 'vendor_id' => $nugget->id, 'name' => 'tomatoes', 'priority' => 'medium']);
    ShoppingListItem::create(['shopping_list_id' => $list->id, 'name' => 'brown sugar', 'priority' => 'low']);
    ShoppingListItem::create(['shopping_list_id' => $list->id, 'vendor_id' => $costco->id, 'name' => 'completed item', 'priority' => 'low', 'is_completed' => true]);

    $this->actingAs($user)
        ->get('/shopping-list/print')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('ShoppingListPrint')
            ->where('title', 'Shopping runs')
            ->where('list.id', $list->id)
            ->has('groups', 3)
            ->where('groups.0.title', 'Costco run')
            ->where('groups.0.items.0.name', 'milk')
            ->where('groups.0.items.0.food_group', 'dairy')
            ->where('groups.0.items.0.storage_type', 'perishable')
            ->where('groups.0.items.0.diet_macros', ['high_fat', 'low_carb'])
            ->where('groups.1.title', 'Nugget Market - West Sacramento run')
            ->where('groups.1.items.0.name', 'tomatoes')
            ->where('groups.2.title', 'Unassigned items')
            ->where('groups.2.items.0.name', 'brown sugar')
            ->missing('groups.0.items.1')
        );
});

test('print view can filter to one vendor run', function () {
    $user = User::factory()->create();
    $costco = Vendor::create(['name' => 'Costco', 'slug' => 'costco']);
    $list = ShoppingList::create(['user_id' => $user->id, 'name' => 'Household shopping list']);

    ShoppingListItem::create(['shopping_list_id' => $list->id, 'vendor_id' => $costco->id, 'name' => 'milk', 'priority' => 'high']);
    ShoppingListItem::create(['shopping_list_id' => $list->id, 'name' => 'brown sugar', 'priority' => 'low']);

    $this->actingAs($user)
        ->get('/shopping-list/print?vendor=costco')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('ShoppingListPrint')
            ->where('title', 'Costco run')
            ->has('groups', 1)
            ->where('groups.0.items.0.name', 'milk')
            ->missing('groups.0.items.1')
        );
});

test('print view returns not found for invalid vendor filters', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get('/shopping-list/print?vendor=missing-store')
        ->assertNotFound();
});

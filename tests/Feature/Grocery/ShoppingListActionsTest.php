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

test('guests are redirected away from the shopping list', function () {
    $this->get('/shopping-list')->assertRedirect('/login');
});

test('authenticated users can view their active shopping list', function () {
    $user = User::factory()->create();
    $vendor = Vendor::create(['name' => 'Costco', 'slug' => 'costco']);

    $this->actingAs($user)
        ->get('/shopping-list')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('ShoppingList')
            ->where('list.name', 'Household shopping list')
            ->has('list.items', 0)
            ->has('vendors', 1)
            ->where('vendors.0.id', $vendor->id)
        );

    $this->assertDatabaseHas('shopping_lists', [
        'user_id' => $user->id,
        'status' => 'active',
    ]);
});

test('authenticated users can create a shopping list item', function () {
    $user = User::factory()->create();
    $vendor = Vendor::create(['name' => 'Costco', 'slug' => 'costco']);

    $this->actingAs($user)
        ->post('/shopping-list/items', [
            'name' => 'milk',
            'priority' => 'high',
            'vendor_id' => $vendor->id,
            'notes' => 'two gallons',
        ])
        ->assertRedirect('/shopping-list');

    $this->assertDatabaseHas('shopping_list_items', [
        'name' => 'milk',
        'priority' => 'high',
        'vendor_id' => $vendor->id,
        'notes' => 'two gallons',
        'is_completed' => false,
    ]);
});

test('users can update priority vendor notes and completion state', function () {
    $user = User::factory()->create();
    $vendor = Vendor::create(['name' => 'Costco', 'slug' => 'costco']);
    $list = ShoppingList::create(['user_id' => $user->id, 'name' => 'Household shopping list']);
    $item = ShoppingListItem::create([
        'shopping_list_id' => $list->id,
        'name' => 'coffee',
        'priority' => 'medium',
    ]);

    $this->actingAs($user)
        ->patch("/shopping-list/items/{$item->id}", [
            'name' => 'Pachamama coffee',
            'priority' => 'urgent',
            'vendor_id' => $vendor->id,
            'notes' => 'whole bean',
            'is_completed' => true,
        ])
        ->assertRedirect('/shopping-list');

    $item->refresh();

    expect($item->name)->toBe('Pachamama coffee');
    expect($item->priority)->toBe('urgent');
    expect($item->vendor_id)->toBe($vendor->id);
    expect($item->notes)->toBe('whole bean');
    expect($item->is_completed)->toBeTrue();
    expect($item->completed_at)->not->toBeNull();
});

test('users cannot update another users item', function () {
    $owner = User::factory()->create();
    $otherUser = User::factory()->create();
    $list = ShoppingList::create(['user_id' => $owner->id, 'name' => 'Household shopping list']);
    $item = ShoppingListItem::create([
        'shopping_list_id' => $list->id,
        'name' => 'milk',
        'priority' => 'medium',
    ]);

    $this->actingAs($otherUser)
        ->patch("/shopping-list/items/{$item->id}", ['priority' => 'low'])
        ->assertNotFound();
});

test('users cannot update their own inactive shopping list item', function () {
    $user = User::factory()->create();
    ShoppingList::create([
        'user_id' => $user->id,
        'name' => 'Household shopping list',
        'status' => 'active',
    ]);
    $inactiveList = ShoppingList::create([
        'user_id' => $user->id,
        'name' => 'Archived shopping list',
        'status' => 'inactive',
    ]);
    $item = ShoppingListItem::create([
        'shopping_list_id' => $inactiveList->id,
        'name' => 'old milk',
        'priority' => 'medium',
    ]);

    $this->actingAs($user)
        ->patch("/shopping-list/items/{$item->id}", ['priority' => 'low'])
        ->assertNotFound();

    expect($item->refresh()->priority)->toBe('medium');
});

test('users cannot delete their own inactive shopping list item', function () {
    $user = User::factory()->create();
    ShoppingList::create([
        'user_id' => $user->id,
        'name' => 'Household shopping list',
        'status' => 'active',
    ]);
    $inactiveList = ShoppingList::create([
        'user_id' => $user->id,
        'name' => 'Archived shopping list',
        'status' => 'inactive',
    ]);
    $item = ShoppingListItem::create([
        'shopping_list_id' => $inactiveList->id,
        'name' => 'old brown sugar',
        'priority' => 'medium',
    ]);

    $this->actingAs($user)
        ->delete("/shopping-list/items/{$item->id}")
        ->assertNotFound();

    $this->assertDatabaseHas('shopping_list_items', ['id' => $item->id]);
});

test('users can delete their own item', function () {
    $user = User::factory()->create();
    $list = ShoppingList::create(['user_id' => $user->id, 'name' => 'Household shopping list']);
    $item = ShoppingListItem::create([
        'shopping_list_id' => $list->id,
        'name' => 'brown sugar',
        'priority' => 'medium',
    ]);

    $this->actingAs($user)
        ->delete("/shopping-list/items/{$item->id}")
        ->assertRedirect('/shopping-list');

    $this->assertDatabaseMissing('shopping_list_items', ['id' => $item->id]);
});

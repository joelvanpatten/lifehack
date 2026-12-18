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

test('authenticated users can view their shopping lists overview', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get('/shopping-list')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('ShoppingListsIndex')
            ->has('lists', 1)
            ->where('lists.0.name', 'Household shopping list')
        );

    $this->assertDatabaseHas('shopping_lists', [
        'user_id' => $user->id,
        'status' => 'active',
    ]);
});

test('authenticated users can view a selected shopping list', function () {
    $user = User::factory()->create();
    $vendor = Vendor::create(['name' => 'Costco', 'slug' => 'costco']);
    $list = ShoppingList::create(['user_id' => $user->id, 'name' => 'Costco restock']);

    $this->actingAs($user)
        ->get("/shopping-list/lists/{$list->id}")
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('ShoppingList')
            ->has('lists', 1)
            ->where('list.name', 'Costco restock')
            ->has('list.items', 0)
            ->has('vendors', 1)
            ->where('vendors.0.id', $vendor->id)
            ->where('foodGroups', ShoppingListItem::FOOD_GROUPS)
            ->where('storageTypes', ShoppingListItem::STORAGE_TYPES)
            ->where('dietMacros', ShoppingListItem::DIET_MACROS)
        );
});

test('authenticated users can view the shopping list edit screen', function () {
    $user = User::factory()->create();
    $list = ShoppingList::create(['user_id' => $user->id, 'name' => 'Costco restock']);

    $this->actingAs($user)
        ->get("/shopping-list/lists/{$list->id}/edit")
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('ShoppingListEdit')
            ->where('list.id', $list->id)
            ->where('list.name', 'Costco restock')
            ->has('lists', 1)
        );
});

test('authenticated users can create a shopping list item', function () {
    $user = User::factory()->create();
    $vendor = Vendor::create(['name' => 'Costco', 'slug' => 'costco']);
    $list = ShoppingList::create(['user_id' => $user->id, 'name' => 'Household shopping list']);

    $this->actingAs($user)
        ->post("/shopping-list/lists/{$list->id}/items", [
            'name' => 'milk',
            'priority' => 'high',
            'food_group' => 'dairy',
            'storage_type' => 'perishable',
            'diet_macros' => ['high_fat', 'low_carb'],
            'vendor_id' => $vendor->id,
            'notes' => 'two gallons',
        ])
        ->assertRedirect("/shopping-list/lists/{$list->id}/edit");

    $item = ShoppingListItem::where('shopping_list_id', $list->id)->where('name', 'milk')->firstOrFail();

    expect($item->priority)->toBe('high');
    expect($item->food_group)->toBe('dairy');
    expect($item->storage_type)->toBe('perishable');
    expect($item->diet_macros)->toBe(['high_fat', 'low_carb']);
    expect($item->vendor_id)->toBe($vendor->id);
    expect($item->notes)->toBe('two gallons');
    expect($item->is_completed)->toBeFalse();
});

test('authenticated users can create a shopping list item without a priority', function () {
    $user = User::factory()->create();
    $list = ShoppingList::create(['user_id' => $user->id, 'name' => 'Household shopping list']);

    $this->actingAs($user)
        ->post("/shopping-list/lists/{$list->id}/items", [
            'name' => 'milk',
        ])
        ->assertRedirect("/shopping-list/lists/{$list->id}/edit")
        ->assertSessionHasNoErrors();

    $this->assertDatabaseHas('shopping_list_items', [
        'name' => 'milk',
        'priority' => null,
        'is_completed' => false,
    ]);
});

test('shopping list item names are unique per list after normalization', function () {
    $user = User::factory()->create();
    $list = ShoppingList::create(['user_id' => $user->id, 'name' => 'Household shopping list']);

    ShoppingListItem::create([
        'shopping_list_id' => $list->id,
        'name' => 'CHEDDAR   CHEESE',
        'priority' => 'medium',
    ]);

    $this->assertDatabaseHas('shopping_list_items', [
        'shopping_list_id' => $list->id,
        'name' => 'cheddar cheese',
    ]);

    $this->actingAs($user)
        ->from("/shopping-list/lists/{$list->id}/edit")
        ->post("/shopping-list/lists/{$list->id}/items", [
            'name' => ' cheddar cheese ',
            'priority' => 'high',
        ])
        ->assertRedirect("/shopping-list/lists/{$list->id}/edit")
        ->assertSessionHasErrors(['name']);

    $this->assertDatabaseCount('shopping_list_items', 1);
});

test('shopping list item names may repeat on different lists', function () {
    $firstUser = User::factory()->create();
    $secondUser = User::factory()->create();
    $secondList = ShoppingList::create(['user_id' => $secondUser->id, 'name' => 'Household shopping list']);

    ShoppingListItem::create([
        'shopping_list_id' => ShoppingList::create(['user_id' => $firstUser->id, 'name' => 'Household shopping list'])->id,
        'name' => 'cheddar cheese',
        'priority' => 'medium',
    ]);

    $this->actingAs($secondUser)
        ->post("/shopping-list/lists/{$secondList->id}/items", [
            'name' => 'CHEDDAR CHEESE',
            'priority' => 'high',
        ])
        ->assertRedirect("/shopping-list/lists/{$secondList->id}/edit")
        ->assertSessionHasNoErrors();

    $this->assertDatabaseCount('shopping_list_items', 2);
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
            'food_group' => 'other',
            'storage_type' => 'shelf_stable',
            'diet_macros' => ['low_carb'],
            'vendor_id' => $vendor->id,
            'notes' => 'whole bean',
            'is_completed' => true,
        ])
        ->assertRedirect("/shopping-list/lists/{$list->id}/edit");

    $item->refresh();

    expect($item->name)->toBe('pachamama coffee');
    expect($item->priority)->toBe('urgent');
    expect($item->food_group)->toBe('other');
    expect($item->storage_type)->toBe('shelf_stable');
    expect($item->diet_macros)->toBe(['low_carb']);
    expect($item->vendor_id)->toBe($vendor->id);
    expect($item->notes)->toBe('whole bean');
    expect($item->is_completed)->toBeTrue();
    expect($item->completed_at)->not->toBeNull();
});

test('users can clear a shopping list item priority', function () {
    $user = User::factory()->create();
    $list = ShoppingList::create(['user_id' => $user->id, 'name' => 'Household shopping list']);
    $item = ShoppingListItem::create([
        'shopping_list_id' => $list->id,
        'name' => 'coffee',
        'priority' => 'medium',
    ]);

    $this->actingAs($user)
        ->patch("/shopping-list/items/{$item->id}", [
            'priority' => null,
        ])
        ->assertRedirect("/shopping-list/lists/{$list->id}/edit")
        ->assertSessionHasNoErrors();

    expect($item->refresh()->priority)->toBeNull();
});

test('users cannot rename an item to a duplicate normalized name on the same list', function () {
    $user = User::factory()->create();
    $list = ShoppingList::create(['user_id' => $user->id, 'name' => 'Household shopping list']);

    ShoppingListItem::create([
        'shopping_list_id' => $list->id,
        'name' => 'CHEDDAR CHEESE',
        'priority' => 'medium',
    ]);

    $item = ShoppingListItem::create([
        'shopping_list_id' => $list->id,
        'name' => 'milk',
        'priority' => 'medium',
    ]);

    $this->actingAs($user)
        ->from("/shopping-list/lists/{$list->id}/edit")
        ->patch("/shopping-list/items/{$item->id}", ['name' => 'cheddar cheese'])
        ->assertRedirect("/shopping-list/lists/{$list->id}/edit")
        ->assertSessionHasErrors(['name']);

    expect($item->refresh()->name)->toBe('milk');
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
        ->assertRedirect("/shopping-list/lists/{$list->id}/edit");

    $this->assertDatabaseMissing('shopping_list_items', ['id' => $item->id]);
});

test('users can store and clear multiple diet macros on an item', function () {
    $user = User::factory()->create();
    $list = ShoppingList::create(['user_id' => $user->id, 'name' => 'Household shopping list']);
    $item = ShoppingListItem::create([
        'shopping_list_id' => $list->id,
        'name' => 'ribeye',
        'priority' => 'medium',
    ]);

    $this->actingAs($user)
        ->patch("/shopping-list/items/{$item->id}", [
            'diet_macros' => ['high_fat', 'high_protein', 'low_carb'],
        ])
        ->assertRedirect("/shopping-list/lists/{$list->id}/edit")
        ->assertSessionHasNoErrors();

    expect($item->refresh()->diet_macros)->toBe(['high_fat', 'high_protein', 'low_carb']);

    $this->actingAs($user)
        ->patch("/shopping-list/items/{$item->id}", [
            'diet_macros' => [],
        ])
        ->assertRedirect("/shopping-list/lists/{$list->id}/edit")
        ->assertSessionHasNoErrors();

    expect($item->refresh()->diet_macros)->toBeNull();
});

test('invalid diet macros are rejected', function () {
    $user = User::factory()->create();
    $list = ShoppingList::create(['user_id' => $user->id, 'name' => 'Household shopping list']);

    $this->actingAs($user)
        ->from("/shopping-list/lists/{$list->id}/edit")
        ->post("/shopping-list/lists/{$list->id}/items", [
            'name' => 'mystery item',
            'diet_macros' => ['keto_magic'],
        ])
        ->assertRedirect("/shopping-list/lists/{$list->id}/edit")
        ->assertSessionHasErrors(['diet_macros.0']);

    $this->assertDatabaseCount('shopping_list_items', 0);
});

test('users can create and view multiple shopping lists', function () {
    $user = User::factory()->create();
    $firstList = ShoppingList::create(['user_id' => $user->id, 'name' => 'Household shopping list']);

    $this->actingAs($user)
        ->post('/shopping-list/lists', ['name' => 'Costco restock'])
        ->assertRedirect();

    $newList = ShoppingList::where('name', 'Costco restock')->firstOrFail();

    $this->actingAs($user)
        ->get("/shopping-list/lists/{$newList->id}")
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('ShoppingList')
            ->where('list.id', $newList->id)
            ->where('list.name', 'Costco restock')
            ->has('lists', 2)
        );

    expect($newList->user_id)->toBe($user->id);
    expect($firstList->refresh()->name)->toBe('Household shopping list');
});

test('users can rename one of their shopping lists', function () {
    $user = User::factory()->create();
    $list = ShoppingList::create(['user_id' => $user->id, 'name' => 'Household shopping list']);

    $this->actingAs($user)
        ->patch("/shopping-list/lists/{$list->id}", ['name' => 'Weekly groceries'])
        ->assertRedirect("/shopping-list/lists/{$list->id}")
        ->assertSessionHasNoErrors();

    expect($list->refresh()->name)->toBe('Weekly groceries');
});

test('users cannot rename another users shopping list', function () {
    $owner = User::factory()->create();
    $otherUser = User::factory()->create();
    $list = ShoppingList::create(['user_id' => $owner->id, 'name' => 'Private groceries']);

    $this->actingAs($otherUser)
        ->patch("/shopping-list/lists/{$list->id}", ['name' => 'Oops'])
        ->assertNotFound();

    expect($list->refresh()->name)->toBe('Private groceries');
});

test('users can delete one of their shopping lists', function () {
    $user = User::factory()->create();
    $list = ShoppingList::create(['user_id' => $user->id, 'name' => 'Old groceries']);
    $item = ShoppingListItem::create([
        'shopping_list_id' => $list->id,
        'name' => 'old milk',
        'priority' => 'low',
    ]);

    $this->actingAs($user)
        ->delete("/shopping-list/lists/{$list->id}")
        ->assertRedirect('/shopping-list');

    $this->assertDatabaseMissing('shopping_lists', ['id' => $list->id]);
    $this->assertDatabaseMissing('shopping_list_items', ['id' => $item->id]);
});

test('users cannot delete another users shopping list', function () {
    $owner = User::factory()->create();
    $otherUser = User::factory()->create();
    $list = ShoppingList::create(['user_id' => $owner->id, 'name' => 'Private groceries']);

    $this->actingAs($otherUser)
        ->delete("/shopping-list/lists/{$list->id}")
        ->assertNotFound();

    $this->assertDatabaseHas('shopping_lists', ['id' => $list->id]);
});

test('users can clone one of their shopping lists', function () {
    $user = User::factory()->create();
    $list = ShoppingList::create(['user_id' => $user->id, 'name' => 'Meal prep']);

    ShoppingListItem::create([
        'shopping_list_id' => $list->id,
        'name' => 'chicken thighs',
        'priority' => 'high',
        'shopping_list_item_type' => 'Protein',
        'sort_order' => 10,
    ]);

    $this->actingAs($user)
        ->post("/shopping-list/lists/{$list->id}/clone", ['name' => 'Meal prep copy'])
        ->assertRedirect();

    $clone = ShoppingList::where('name', 'Meal prep copy')->firstOrFail();

    $this->assertDatabaseHas('shopping_list_items', [
        'shopping_list_id' => $clone->id,
        'name' => 'chicken thighs',
        'priority' => 'high',
        'shopping_list_item_type' => 'Protein',
    ]);
});

test('users can move a shopping list item to another list', function () {
    $user = User::factory()->create();
    $source = ShoppingList::create(['user_id' => $user->id, 'name' => 'This week']);
    $target = ShoppingList::create(['user_id' => $user->id, 'name' => 'Next week']);
    $item = ShoppingListItem::create([
        'shopping_list_id' => $source->id,
        'name' => 'broccoli',
        'priority' => 'medium',
        'shopping_list_item_type' => 'Veggie',
    ]);

    $this->actingAs($user)
        ->post("/shopping-list/items/{$item->id}/transfer", [
            'target_list_id' => $target->id,
            'mode' => 'move',
        ])
        ->assertRedirect("/shopping-list/lists/{$target->id}");

    expect($item->refresh()->shopping_list_id)->toBe($target->id);
    expect($item->shopping_list_item_type)->toBe('Veggie');
});

test('users can copy a shopping list item to another list', function () {
    $user = User::factory()->create();
    $source = ShoppingList::create(['user_id' => $user->id, 'name' => 'This week']);
    $target = ShoppingList::create(['user_id' => $user->id, 'name' => 'Pantry restock']);
    $item = ShoppingListItem::create([
        'shopping_list_id' => $source->id,
        'name' => 'rice',
        'priority' => 'low',
        'shopping_list_item_type' => 'Pantry',
    ]);

    $this->actingAs($user)
        ->post("/shopping-list/items/{$item->id}/transfer", [
            'target_list_id' => $target->id,
            'mode' => 'clone',
        ])
        ->assertRedirect("/shopping-list/lists/{$source->id}");

    expect($item->refresh()->shopping_list_id)->toBe($source->id);

    $this->assertDatabaseHas('shopping_list_items', [
        'shopping_list_id' => $target->id,
        'name' => 'rice',
        'priority' => 'low',
        'shopping_list_item_type' => 'Pantry',
    ]);
});

test('users can bulk move shopping list items to another list', function () {
    $user = User::factory()->create();
    $source = ShoppingList::create(['user_id' => $user->id, 'name' => 'This week']);
    $target = ShoppingList::create(['user_id' => $user->id, 'name' => 'Next week']);
    $first = ShoppingListItem::create(['shopping_list_id' => $source->id, 'name' => 'broccoli', 'priority' => 'medium']);
    $second = ShoppingListItem::create(['shopping_list_id' => $source->id, 'name' => 'rice', 'priority' => 'low']);

    $this->actingAs($user)
        ->post("/shopping-list/lists/{$source->id}/items/bulk", [
            'item_ids' => [$first->id, $second->id],
            'action' => 'move',
            'target_list_id' => $target->id,
        ])
        ->assertRedirect("/shopping-list/lists/{$source->id}/edit")
        ->assertSessionHas('success', '2 selected item(s) moved to Next week.');

    expect($first->refresh()->shopping_list_id)->toBe($target->id);
    expect($second->refresh()->shopping_list_id)->toBe($target->id);
});

test('users can bulk clone shopping list items to another list', function () {
    $user = User::factory()->create();
    $source = ShoppingList::create(['user_id' => $user->id, 'name' => 'This week']);
    $target = ShoppingList::create(['user_id' => $user->id, 'name' => 'Next week']);
    $item = ShoppingListItem::create([
        'shopping_list_id' => $source->id,
        'name' => 'chicken thighs',
        'priority' => 'high',
        'shopping_list_item_type' => 'Protein',
    ]);

    $this->actingAs($user)
        ->post("/shopping-list/lists/{$source->id}/items/bulk", [
            'item_ids' => [$item->id],
            'action' => 'clone',
            'target_list_id' => $target->id,
        ])
        ->assertRedirect("/shopping-list/lists/{$source->id}/edit")
        ->assertSessionHas('success', '1 selected item(s) cloned to Next week.');

    expect($item->refresh()->shopping_list_id)->toBe($source->id);
    $this->assertDatabaseHas('shopping_list_items', [
        'shopping_list_id' => $target->id,
        'name' => 'chicken thighs',
        'shopping_list_item_type' => 'Protein',
    ]);
});

test('users can bulk delete shopping list items', function () {
    $user = User::factory()->create();
    $list = ShoppingList::create(['user_id' => $user->id, 'name' => 'This week']);
    $first = ShoppingListItem::create(['shopping_list_id' => $list->id, 'name' => 'broccoli', 'priority' => 'medium']);
    $second = ShoppingListItem::create(['shopping_list_id' => $list->id, 'name' => 'rice', 'priority' => 'low']);

    $this->actingAs($user)
        ->post("/shopping-list/lists/{$list->id}/items/bulk", [
            'item_ids' => [$first->id, $second->id],
            'action' => 'delete',
        ])
        ->assertRedirect("/shopping-list/lists/{$list->id}/edit")
        ->assertSessionHas('success', '2 selected item(s) deleted.');

    $this->assertDatabaseMissing('shopping_list_items', ['id' => $first->id]);
    $this->assertDatabaseMissing('shopping_list_items', ['id' => $second->id]);
});

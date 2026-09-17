<?php

use App\Models\ShoppingListItem;
use App\Models\User;
use App\Services\Grocery\ShoppingListManager;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('a user gets one reusable active shopping list', function () {
    $user = User::factory()->create();
    $manager = app(ShoppingListManager::class);

    $firstList = $manager->getActiveListFor($user);
    $secondList = $manager->getActiveListFor($user);

    expect($secondList->id)->toBe($firstList->id);
    expect($firstList->name)->toBe('Household shopping list');
    expect($firstList->status)->toBe('active');
    $this->assertDatabaseCount('shopping_lists', 1);
});

test('duplicate active shopping lists are rejected for the same user', function () {
    $user = User::factory()->create();

    $user->shoppingLists()->create([
        'name' => 'Household shopping list',
        'status' => 'active',
    ]);

    expect(fn () => $user->shoppingLists()->create([
        'name' => 'Second active list',
        'status' => 'active',
    ]))->toThrow(UniqueConstraintViolationException::class);
});

test('shopping list items expose the supported priority values', function () {
    expect(ShoppingListItem::PRIORITIES)->toBe(['urgent', 'high', 'medium', 'low']);
});

test('next sort order increments from existing list items', function () {
    $user = User::factory()->create();
    $manager = app(ShoppingListManager::class);
    $list = $manager->getActiveListFor($user);

    $list->items()->create([
        'name' => 'milk',
        'priority' => 'high',
        'sort_order' => 10,
    ]);

    expect($manager->nextSortOrder($list))->toBe(20);
});

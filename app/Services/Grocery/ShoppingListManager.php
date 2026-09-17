<?php

namespace App\Services\Grocery;

use App\Models\ShoppingList;
use App\Models\ShoppingListItem;
use App\Models\User;

class ShoppingListManager
{
    public function getActiveListFor(User $user): ShoppingList
    {
        return ShoppingList::firstOrCreate(
            [
                'user_id' => $user->id,
                'status' => 'active',
            ],
            [
                'name' => 'Household shopping list',
            ]
        );
    }

    public function nextSortOrder(ShoppingList $list): int
    {
        return ((int) $list->items()->max('sort_order')) + 10;
    }

    public function abortUnlessItemBelongsToUser(ShoppingListItem $item, User $user): void
    {
        abort_unless(
            $item->shoppingList()
                ->where('user_id', $user->id)
                ->where('status', 'active')
                ->exists(),
            404
        );
    }
}

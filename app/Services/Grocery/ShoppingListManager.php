<?php

namespace App\Services\Grocery;

use App\Models\ShoppingList;
use App\Models\ShoppingListItem;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

class ShoppingListManager
{
    public function getDefaultListFor(User $user): ShoppingList
    {
        $list = $this->getListsFor($user)->first();

        if ($list) {
            return $list;
        }

        return $this->createListFor($user, 'Household shopping list');
    }

    public function getActiveListFor(User $user): ShoppingList
    {
        return $this->getDefaultListFor($user);
    }

    public function getListFor(User $user, int $listId): ShoppingList
    {
        return ShoppingList::query()
            ->where('user_id', $user->id)
            ->where('status', 'active')
            ->findOrFail($listId);
    }

    public function getListsFor(User $user): Collection
    {
        return ShoppingList::query()
            ->where('user_id', $user->id)
            ->where('status', 'active')
            ->withCount([
                'items',
                'items as open_items_count' => fn ($query) => $query->where('is_completed', false),
            ])
            ->orderBy('created_at')
            ->orderBy('id')
            ->get();
    }

    public function createListFor(User $user, string $name): ShoppingList
    {
        return ShoppingList::create([
            'user_id' => $user->id,
            'name' => trim($name),
            'status' => 'active',
        ]);
    }

    public function cloneListFor(User $user, ShoppingList $source, ?string $name = null): ShoppingList
    {
        $this->abortUnlessListBelongsToUser($source, $user);

        $clone = $this->createListFor($user, $name ?: $source->name.' copy');

        $source->loadMissing('items');

        foreach ($source->items as $item) {
            $clone->items()->create($this->copyableItemAttributes($item));
        }

        return $clone;
    }

    public function nextSortOrder(ShoppingList $list): int
    {
        return ((int) $list->items()->max('sort_order')) + 10;
    }

    public function abortUnlessListBelongsToUser(ShoppingList $list, User $user): void
    {
        abort_unless(
            $list->user_id === $user->id && $list->status === 'active',
            404
        );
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

    public function copyableItemAttributes(ShoppingListItem $item): array
    {
        return [
            'vendor_id' => $item->vendor_id,
            'name' => $item->name,
            'notes' => $item->notes,
            'priority' => $item->priority,
            'food_group' => $item->food_group,
            'storage_type' => $item->storage_type,
            'diet_macros' => $item->diet_macros,
            'is_completed' => $item->is_completed,
            'completed_at' => $item->completed_at,
            'sort_order' => $item->sort_order,
        ];
    }
}

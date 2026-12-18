<?php

namespace App\Http\Controllers;

use App\Models\ShoppingList;
use App\Models\ShoppingListItem;
use App\Models\Vendor;
use App\Services\Grocery\ShoppingListManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class ShoppingListController extends Controller
{
    public function index(Request $request, ShoppingListManager $lists): Response
    {
        $lists->getDefaultListFor($request->user());

        return Inertia::render('ShoppingListsIndex', [
            'lists' => $this->formatLists($lists->getListsFor($request->user())),
        ]);
    }

    public function show(Request $request, ShoppingList $list, ShoppingListManager $lists): Response
    {
        $lists->abortUnlessListBelongsToUser($list, $request->user());
        $list->load(['items.vendor']);

        return Inertia::render('ShoppingList', [
            'lists' => $this->formatLists($lists->getListsFor($request->user())),
            'list' => $this->formatList($list),
            'vendors' => Vendor::orderBy('sort_order')->orderBy('name')->get(['id', 'name', 'slug', 'location_name']),
            'priorities' => ShoppingListItem::PRIORITIES,
            'foodGroups' => ShoppingListItem::FOOD_GROUPS,
            'storageTypes' => ShoppingListItem::STORAGE_TYPES,
            'dietMacros' => ShoppingListItem::DIET_MACROS,
        ]);
    }

    public function edit(Request $request, ShoppingList $list, ShoppingListManager $lists): Response
    {
        $lists->abortUnlessListBelongsToUser($list, $request->user());
        $list->load(['items.vendor']);

        return Inertia::render('ShoppingListEdit', [
            'lists' => $this->formatLists($lists->getListsFor($request->user())),
            'list' => $this->formatList($list),
            'vendors' => Vendor::orderBy('sort_order')->orderBy('name')->get(['id', 'name', 'slug', 'location_name']),
            'priorities' => ShoppingListItem::PRIORITIES,
            'foodGroups' => ShoppingListItem::FOOD_GROUPS,
            'storageTypes' => ShoppingListItem::STORAGE_TYPES,
            'dietMacros' => ShoppingListItem::DIET_MACROS,
        ]);
    }

    public function storeList(Request $request, ShoppingListManager $lists): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
        ]);

        $list = $lists->createListFor($request->user(), $validated['name']);

        return redirect()->route('shopping-list.edit', $list);
    }

    public function updateList(Request $request, ShoppingList $list, ShoppingListManager $lists): RedirectResponse
    {
        $lists->abortUnlessListBelongsToUser($list, $request->user());

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
        ]);

        $list->update([
            'name' => trim($validated['name']),
        ]);

        return redirect()->route('shopping-list.show', $list);
    }

    public function cloneList(Request $request, ShoppingList $list, ShoppingListManager $lists): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['nullable', 'string', 'max:255'],
        ]);

        $clone = $lists->cloneListFor($request->user(), $list, $validated['name'] ?? null);

        return redirect()->route('shopping-list.show', $clone);
    }

    public function destroyList(Request $request, ShoppingList $list, ShoppingListManager $lists): RedirectResponse
    {
        $lists->abortUnlessListBelongsToUser($list, $request->user());
        $list->delete();

        return redirect()->route('shopping-list.index');
    }

    public function store(Request $request, ShoppingList $list, ShoppingListManager $lists): RedirectResponse
    {
        $lists->abortUnlessListBelongsToUser($list, $request->user());

        $validated = $request->validate($this->rules());
        $name = ShoppingListItem::normalizeName($validated['name']);

        $this->validateUniqueName($list->id, $name);

        $list->items()->create([
            'name' => $name,
            'priority' => $validated['priority'] ?? null,
            'food_group' => $validated['food_group'] ?? null,
            'storage_type' => $validated['storage_type'] ?? null,
            'diet_macros' => $this->normalizeDietMacros($validated['diet_macros'] ?? null),
            'vendor_id' => $validated['vendor_id'] ?? null,
            'notes' => isset($validated['notes']) ? trim($validated['notes']) : null,
            'sort_order' => $lists->nextSortOrder($list),
        ]);

        return redirect()->route('shopping-list.edit', $list);
    }

    public function update(Request $request, ShoppingListItem $item, ShoppingListManager $lists): RedirectResponse
    {
        $lists->abortUnlessItemBelongsToUser($item, $request->user());

        $validated = $request->validate($this->rules(required: false));
        $updates = $validated;

        if (array_key_exists('name', $updates)) {
            $updates['name'] = ShoppingListItem::normalizeName($updates['name']);
            $this->validateUniqueName($item->shopping_list_id, $updates['name'], $item->id);
        }

        if (array_key_exists('notes', $updates) && $updates['notes'] !== null) {
            $updates['notes'] = trim($updates['notes']);
        }

        if (array_key_exists('diet_macros', $updates)) {
            $updates['diet_macros'] = $this->normalizeDietMacros($updates['diet_macros']);
        }

        if (array_key_exists('is_completed', $updates)) {
            $updates['completed_at'] = $updates['is_completed'] ? Carbon::now() : null;
        }

        $item->update($updates);

        return redirect()->route('shopping-list.edit', $item->shopping_list_id);
    }

    public function transfer(Request $request, ShoppingListItem $item, ShoppingListManager $lists): RedirectResponse
    {
        $lists->abortUnlessItemBelongsToUser($item, $request->user());

        $validated = $request->validate([
            'target_list_id' => ['required', 'integer', 'exists:shopping_lists,id'],
            'mode' => ['required', 'string', Rule::in(['move', 'clone'])],
        ]);

        $targetList = $lists->getListFor($request->user(), (int) $validated['target_list_id']);
        $this->validateUniqueName($targetList->id, $item->name);

        $attributes = $lists->copyableItemAttributes($item);
        $attributes['sort_order'] = $lists->nextSortOrder($targetList);

        if ($validated['mode'] === 'clone') {
            $targetList->items()->create($attributes);
        } else {
            $item->update([
                ...$attributes,
                'shopping_list_id' => $targetList->id,
            ]);
        }

        return redirect()->route('shopping-list.show', $validated['mode'] === 'clone' ? $item->shopping_list_id : $targetList->id);
    }

    public function bulkItems(Request $request, ShoppingList $list, ShoppingListManager $lists): RedirectResponse
    {
        $lists->abortUnlessListBelongsToUser($list, $request->user());

        $validated = $request->validate([
            'item_ids' => ['required', 'array', 'min:1'],
            'item_ids.*' => ['integer', 'exists:shopping_list_items,id'],
            'action' => ['required', 'string', Rule::in(['move', 'clone', 'delete'])],
            'target_list_id' => ['required_if:action,move,clone', 'nullable', 'integer', 'exists:shopping_lists,id'],
        ]);

        $items = ShoppingListItem::query()
            ->where('shopping_list_id', $list->id)
            ->whereIn('id', $validated['item_ids'])
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        abort_unless($items->count() === count(array_unique($validated['item_ids'])), 404);

        if ($validated['action'] === 'delete') {
            $itemCount = $items->count();

            ShoppingListItem::query()
                ->whereIn('id', $items->pluck('id'))
                ->delete();

            return redirect()
                ->route('shopping-list.edit', $list)
                ->with('success', "{$itemCount} selected item(s) deleted.");
        }

        $targetList = $lists->getListFor($request->user(), (int) $validated['target_list_id']);

        if ($targetList->id === $list->id) {
            throw ValidationException::withMessages([
                'target_list_id' => 'Choose a different list for bulk move or clone.',
            ]);
        }

        foreach ($items as $item) {
            $this->validateUniqueName($targetList->id, $item->name);
        }

        $itemCount = $items->count();

        foreach ($items as $item) {
            $attributes = $lists->copyableItemAttributes($item);
            $attributes['sort_order'] = $lists->nextSortOrder($targetList);

            if ($validated['action'] === 'clone') {
                $targetList->items()->create($attributes);
            } else {
                $item->update([
                    ...$attributes,
                    'shopping_list_id' => $targetList->id,
                ]);
            }
        }

        $verb = $validated['action'] === 'clone' ? 'cloned' : 'moved';

        return redirect()
            ->route('shopping-list.edit', $list)
            ->with('success', "{$itemCount} selected item(s) {$verb} to {$targetList->name}.");
    }

    public function destroy(Request $request, ShoppingListItem $item, ShoppingListManager $lists): RedirectResponse
    {
        $lists->abortUnlessItemBelongsToUser($item, $request->user());
        $listId = $item->shopping_list_id;
        $item->delete();

        return redirect()->route('shopping-list.edit', $listId);
    }

    private function rules(bool $required = true): array
    {
        $presence = $required ? 'required' : 'sometimes';

        return [
            'name' => [$presence, 'string', 'max:255'],
            'priority' => [...($required ? [] : ['sometimes']), 'nullable', 'string', Rule::in(ShoppingListItem::PRIORITIES)],
            'food_group' => ['sometimes', 'nullable', 'string', Rule::in(ShoppingListItem::FOOD_GROUPS)],
            'storage_type' => ['sometimes', 'nullable', 'string', Rule::in(ShoppingListItem::STORAGE_TYPES)],
            'diet_macros' => ['sometimes', 'nullable', 'array'],
            'diet_macros.*' => ['string', Rule::in(ShoppingListItem::DIET_MACROS)],
            'vendor_id' => ['sometimes', 'nullable', 'integer', 'exists:vendors,id'],
            'notes' => ['sometimes', 'nullable', 'string', 'max:1000'],
            'is_completed' => ['sometimes', 'boolean'],
        ];
    }

    private function validateUniqueName(int $listId, string $name, ?int $exceptItemId = null): void
    {
        $query = ShoppingListItem::query()
            ->where('shopping_list_id', $listId)
            ->where('name', ShoppingListItem::normalizeName($name));

        if ($exceptItemId !== null) {
            $query->whereKeyNot($exceptItemId);
        }

        if ($query->exists()) {
            throw ValidationException::withMessages([
                'name' => 'This item is already on the list.',
            ]);
        }
    }

    /**
     * @param  array<int, string>|null  $macros
     * @return array<int, string>|null
     */
    private function normalizeDietMacros(?array $macros): ?array
    {
        if ($macros === null) {
            return null;
        }

        $normalized = array_values(array_unique(array_filter(
            $macros,
            fn ($macro) => is_string($macro) && in_array($macro, ShoppingListItem::DIET_MACROS, true)
        )));

        return $normalized === [] ? null : $normalized;
    }

    private function formatLists(iterable $lists): array
    {
        return collect($lists)
            ->map(fn (ShoppingList $list) => [
                'id' => $list->id,
                'name' => $list->name,
                'items_count' => $list->items_count ?? 0,
                'open_items_count' => $list->open_items_count ?? 0,
            ])
            ->values()
            ->all();
    }

    private function formatList(ShoppingList $list): array
    {
        return [
            'id' => $list->id,
            'name' => $list->name,
            'items' => $list->items
                ->sortBy([['is_completed', 'asc'], ['sort_order', 'asc'], ['name', 'asc']])
                ->values()
                ->map(fn (ShoppingListItem $item) => [
                    'id' => $item->id,
                    'name' => $item->name,
                    'notes' => $item->notes,
                    'priority' => $item->priority,
                    'food_group' => $item->food_group,
                    'storage_type' => $item->storage_type,
                    'diet_macros' => $item->diet_macros ?? [],
                    'is_completed' => $item->is_completed,
                    'vendor_id' => $item->vendor_id,
                    'vendor' => $item->vendor ? [
                        'id' => $item->vendor->id,
                        'name' => $item->vendor->name,
                        'slug' => $item->vendor->slug,
                        'location_name' => $item->vendor->location_name,
                    ] : null,
                ]),
        ];
    }
}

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
use Inertia\Inertia;
use Inertia\Response;

class ShoppingListController extends Controller
{
    public function index(Request $request, ShoppingListManager $lists): Response
    {
        $list = $lists->getActiveListFor($request->user());
        $list->load(['items.vendor']);

        return Inertia::render('ShoppingList', [
            'list' => $this->formatList($list),
            'vendors' => Vendor::orderBy('sort_order')->orderBy('name')->get(['id', 'name', 'slug', 'location_name']),
            'priorities' => ShoppingListItem::PRIORITIES,
        ]);
    }

    public function store(Request $request, ShoppingListManager $lists): RedirectResponse
    {
        $validated = $request->validate($this->rules());
        $list = $lists->getActiveListFor($request->user());

        $list->items()->create([
            'name' => trim($validated['name']),
            'priority' => $validated['priority'],
            'vendor_id' => $validated['vendor_id'] ?? null,
            'notes' => isset($validated['notes']) ? trim($validated['notes']) : null,
            'sort_order' => $lists->nextSortOrder($list),
        ]);

        return redirect()->route('shopping-list.index');
    }

    public function update(Request $request, ShoppingListItem $item, ShoppingListManager $lists): RedirectResponse
    {
        $lists->abortUnlessItemBelongsToUser($item, $request->user());

        $validated = $request->validate($this->rules(required: false));
        $updates = $validated;

        if (array_key_exists('name', $updates)) {
            $updates['name'] = trim($updates['name']);
        }

        if (array_key_exists('notes', $updates) && $updates['notes'] !== null) {
            $updates['notes'] = trim($updates['notes']);
        }

        if (array_key_exists('is_completed', $updates)) {
            $updates['completed_at'] = $updates['is_completed'] ? Carbon::now() : null;
        }

        $item->update($updates);

        return redirect()->route('shopping-list.index');
    }

    public function destroy(Request $request, ShoppingListItem $item, ShoppingListManager $lists): RedirectResponse
    {
        $lists->abortUnlessItemBelongsToUser($item, $request->user());
        $item->delete();

        return redirect()->route('shopping-list.index');
    }

    private function rules(bool $required = true): array
    {
        $presence = $required ? 'required' : 'sometimes';

        return [
            'name' => [$presence, 'string', 'max:255'],
            'priority' => [$presence, 'string', Rule::in(ShoppingListItem::PRIORITIES)],
            'vendor_id' => ['sometimes', 'nullable', 'integer', 'exists:vendors,id'],
            'notes' => ['sometimes', 'nullable', 'string', 'max:1000'],
            'is_completed' => ['sometimes', 'boolean'],
        ];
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

<?php

namespace App\Http\Controllers;

use App\Models\ShoppingListItem;
use App\Models\Vendor;
use App\Services\Grocery\ShoppingListManager;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ShoppingListPrintController extends Controller
{
    public function __invoke(Request $request, ShoppingListManager $lists): Response
    {
        $list = $lists->getActiveListFor($request->user());
        $list->load(['items.vendor']);

        $vendorFilter = $request->query('vendor');
        $vendors = Vendor::orderBy('sort_order')->orderBy('name')->get();

        if ($vendorFilter === 'unassigned') {
            $groups = [$this->group('Unassigned items', null, $list->items->whereNull('vendor_id'))];
            $title = 'Unassigned items';
        } elseif (is_string($vendorFilter) && $vendorFilter !== '') {
            $vendor = $vendors->firstWhere('slug', $vendorFilter);
            abort_unless($vendor, 404);

            $groups = [$this->group($this->vendorRunTitle($vendor), $vendor->slug, $list->items->where('vendor_id', $vendor->id))];
            $title = $this->vendorRunTitle($vendor);
        } else {
            $groups = $vendors
                ->map(fn (Vendor $vendor) => $this->group($this->vendorRunTitle($vendor), $vendor->slug, $list->items->where('vendor_id', $vendor->id)))
                ->push($this->group('Unassigned items', 'unassigned', $list->items->whereNull('vendor_id')))
                ->values()
                ->all();
            $title = 'Shopping runs';
        }

        return Inertia::render('ShoppingListPrint', [
            'title' => $title,
            'groups' => $groups,
        ]);
    }

    private function group(string $title, ?string $slug, iterable $items): array
    {
        return [
            'title' => $title,
            'slug' => $slug,
            'items' => collect($items)
                ->where('is_completed', false)
                ->sortBy(fn (ShoppingListItem $item) => sprintf(
                    '%d-%05d-%s',
                    array_search($item->priority, ShoppingListItem::PRIORITIES, true),
                    $item->sort_order,
                    $item->name
                ))
                ->values()
                ->map(fn (ShoppingListItem $item) => [
                    'id' => $item->id,
                    'name' => $item->name,
                    'notes' => $item->notes,
                    'priority' => $item->priority,
                ])
                ->all(),
        ];
    }

    private function vendorRunTitle(Vendor $vendor): string
    {
        return trim($vendor->name.' '.($vendor->location_name ? '- '.$vendor->location_name : '')).' run';
    }
}

<?php

namespace Database\Seeders;

use App\Models\ShoppingList;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Database\Seeder;

class GrocerySeeder extends Seeder
{
    public function run(): void
    {
        $costco = Vendor::updateOrCreate(
            ['slug' => 'costco'],
            ['name' => 'Costco', 'location_name' => null, 'sort_order' => 10]
        );

        Vendor::updateOrCreate(
            ['slug' => 'nugget-market-west-sacramento'],
            ['name' => 'Nugget Market', 'location_name' => 'West Sacramento', 'sort_order' => 20]
        );

        $customer = User::where('email', 'customer@example.com')->first();

        if (! $customer) {
            return;
        }

        $list = ShoppingList::firstOrCreate(
            ['user_id' => $customer->id, 'status' => 'active'],
            ['name' => 'Household shopping list']
        );

        $items = [
            ['name' => 'brown sugar', 'notes' => null, 'vendor_id' => null],
            ['name' => 'hamburger buns', 'notes' => null, 'vendor_id' => null],
            ['name' => 'tomatoes', 'notes' => null, 'vendor_id' => null],
            ['name' => 'frozen tater tots', 'notes' => null, 'vendor_id' => null],
            ['name' => 'flea medicine for the cat', 'notes' => null, 'vendor_id' => null],
            ['name' => 'milk', 'notes' => null, 'vendor_id' => $costco->id],
            ['name' => 'creamer', 'notes' => null, 'vendor_id' => null],
            ['name' => 'heavy whipping cream', 'notes' => null, 'vendor_id' => null],
            ['name' => 'Pachamama coffee', 'notes' => 'whole bean', 'vendor_id' => null],
        ];

        foreach ($items as $index => $item) {
            $list->items()->updateOrCreate(
                ['name' => $item['name']],
                [
                    'notes' => $item['notes'],
                    'vendor_id' => $item['vendor_id'],
                    'priority' => 'medium',
                    'sort_order' => ($index + 1) * 10,
                ]
            );
        }
    }
}

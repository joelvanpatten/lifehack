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

        $customer = $this->getUser('customer@example.com');
        if ($customer) {
            $this->makeShoppingList($customer, $costco);
        }

        $admin = $this->getUser('admin@example.com');
        if ($admin) {
            $this->makeShoppingList($admin, $costco);
        }
    }

    private function getUser(string $email): ?User
    {
        $user = User::where('email', $email)->first();

        if (! $user) {
            return null;
        }

        return $user;
    }

    private function makeShoppingList(User $user, Vendor $costco)
    {
        $list = ShoppingList::firstOrCreate(
            ['user_id' => $user->id, 'status' => 'active'],
            ['name' => 'Household shopping list']
        );

        $items = [
            ['name' => 'brown sugar', 'notes' => null, 'vendor_id' => null, 'food_group' => 'other', 'storage_type' => 'shelf_stable'],
            ['name' => 'hamburger buns', 'notes' => null, 'vendor_id' => null, 'food_group' => 'grain', 'storage_type' => 'perishable'],
            ['name' => 'tomatoes', 'notes' => null, 'vendor_id' => null, 'food_group' => 'veggie', 'storage_type' => 'perishable'],
            ['name' => 'frozen tater tots', 'notes' => null, 'vendor_id' => null, 'food_group' => 'other', 'storage_type' => 'frozen'],
            ['name' => 'flea medicine for the cat', 'notes' => null, 'vendor_id' => null, 'food_group' => null, 'storage_type' => null],
            ['name' => 'milk', 'notes' => null, 'vendor_id' => $costco->id, 'food_group' => 'dairy', 'storage_type' => 'perishable'],
            ['name' => 'creamer', 'notes' => null, 'vendor_id' => null, 'food_group' => 'dairy', 'storage_type' => 'perishable'],
            ['name' => 'heavy whipping cream', 'notes' => null, 'vendor_id' => null, 'food_group' => 'dairy', 'storage_type' => 'perishable'],
            ['name' => 'Pachamama coffee', 'notes' => 'whole bean', 'vendor_id' => null, 'food_group' => 'other', 'storage_type' => 'shelf_stable'],
        ];

        foreach ($items as $index => $item) {
            $list->items()->updateOrCreate(
                ['name' => $item['name']],
                [
                    'notes' => $item['notes'],
                    'vendor_id' => $item['vendor_id'],
                    'food_group' => $item['food_group'],
                    'storage_type' => $item['storage_type'],
                    'priority' => 'medium',
                    'sort_order' => ($index + 1) * 10,
                ]
            );
        }
    }
}

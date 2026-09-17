# Grocery Shopping List MVP Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Build a login-protected grocery shopping list MVP with optional vendor assignment, item priority, completion tracking, and printable vendor runs.

**Architecture:** Add a small Grocery domain to the Laravel app: vendors are global reference data, each user gets one active shopping list, and shopping list items belong to that active list. Inertia controllers provide page props to Vue pages for the working list and print view; item changes use normal Laravel form posts/patches/deletes.

**Tech Stack:** Laravel 12, Inertia Laravel, Vue 3 Composition API, TypeScript, Tailwind CSS, Pest, Vite.

**Spec:** `docs/superpowers/specs/2026-09-17-grocery-shopping-list-mvp-design.md`

## Global Constraints

- All grocery UI and mutation routes must live behind the existing `auth` and `verified` web middleware.
- MVP scope is one active shopping list per user.
- Starter vendors are `Costco` and `Nugget Market` with `location_name` of `West Sacramento`.
- Starter demo items are attached to the demo customer created by existing seeders.
- Priority values are exactly `urgent`, `high`, `medium`, and `low`.
- Vendor assignment is optional for every item.
- Completed items remain in the database and are hidden by default in print views.
- Existing financial ratio graph functionality must remain available.
- Commit messages must follow Scoped Commits.

---

## File Structure

- Create `database/migrations/2026_09_17_000001_create_vendors_table.php`: global vendor reference table.
- Create `database/migrations/2026_09_17_000002_create_shopping_lists_table.php`: one active list per user.
- Create `database/migrations/2026_09_17_000003_create_shopping_list_items_table.php`: list items with vendor, priority, and completion state.
- Create `app/Models/Vendor.php`: vendor model and item relationship.
- Create `app/Models/ShoppingList.php`: active list model and item/user relationships.
- Create `app/Models/ShoppingListItem.php`: item model, casts, priority constants, list/vendor relationships.
- Modify `app/Models/User.php`: add `shoppingLists()` and `activeShoppingList()` relationships.
- Create `app/Services/Grocery/ShoppingListManager.php`: resolve active lists, calculate sort order, and enforce item ownership.
- Create `database/seeders/GrocerySeeder.php`: seed vendors and the demo customer's starter list.
- Modify `database/seeders/DatabaseSeeder.php`: run `GrocerySeeder` after `DemoUserSeeder`.
- Create `app/Http/Controllers/ShoppingListController.php`: show active list and mutate items.
- Create `app/Http/Controllers/ShoppingListPrintController.php`: render printable grouped vendor runs.
- Modify `routes/web.php`: add protected shopping list routes.
- Create `resources/js/pages/ShoppingList.vue`: authenticated working list UI.
- Create `resources/js/pages/ShoppingListPrint.vue`: authenticated print-friendly UI.
- Modify `resources/js/components/AppSidebar.vue`: add Shopping List navigation.
- Create `tests/Feature/Grocery/ShoppingListDomainTest.php`: schema/model/service behavior.
- Create `tests/Feature/Grocery/GrocerySeederTest.php`: vendor and demo item seeding.
- Create `tests/Feature/Grocery/ShoppingListActionsTest.php`: page access and item mutations.
- Create `tests/Feature/Grocery/ShoppingListPrintTest.php`: print page and vendor filtering.

---

### Task 1: Domain Schema, Models, And Active List Resolver

**Files:**
- Create: `database/migrations/2026_09_17_000001_create_vendors_table.php`
- Create: `database/migrations/2026_09_17_000002_create_shopping_lists_table.php`
- Create: `database/migrations/2026_09_17_000003_create_shopping_list_items_table.php`
- Create: `app/Models/Vendor.php`
- Create: `app/Models/ShoppingList.php`
- Create: `app/Models/ShoppingListItem.php`
- Create: `app/Services/Grocery/ShoppingListManager.php`
- Modify: `app/Models/User.php`
- Test: `tests/Feature/Grocery/ShoppingListDomainTest.php`

**Interfaces:**
- Produces: `App\Services\Grocery\ShoppingListManager::getActiveListFor(User $user): ShoppingList`
- Produces: `App\Services\Grocery\ShoppingListManager::nextSortOrder(ShoppingList $list): int`
- Produces: `App\Services\Grocery\ShoppingListManager::abortUnlessItemBelongsToUser(ShoppingListItem $item, User $user): void`
- Produces: `App\Models\ShoppingListItem::PRIORITIES`

- [ ] **Step 1: Write the failing domain test**

Create `tests/Feature/Grocery/ShoppingListDomainTest.php`:

```php
<?php

use App\Models\ShoppingListItem;
use App\Models\User;
use App\Services\Grocery\ShoppingListManager;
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
```

- [ ] **Step 2: Run the domain test to verify it fails**

Run: `php artisan test tests/Feature/Grocery/ShoppingListDomainTest.php`

Expected: FAIL because `App\Services\Grocery\ShoppingListManager` and `App\Models\ShoppingListItem` do not exist.

- [ ] **Step 3: Add migrations**

Create `database/migrations/2026_09_17_000001_create_vendors_table.php`:

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vendors', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('location_name')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vendors');
    }
};
```

Create `database/migrations/2026_09_17_000002_create_shopping_lists_table.php`:

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shopping_lists', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name')->default('Household shopping list');
            $table->string('status')->default('active');
            $table->timestamps();

            $table->index(['user_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shopping_lists');
    }
};
```

Create `database/migrations/2026_09_17_000003_create_shopping_list_items_table.php`:

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shopping_list_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shopping_list_id')->constrained()->cascadeOnDelete();
            $table->foreignId('vendor_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name');
            $table->text('notes')->nullable();
            $table->string('priority')->default('medium');
            $table->boolean('is_completed')->default(false);
            $table->timestamp('completed_at')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['shopping_list_id', 'is_completed']);
            $table->index(['shopping_list_id', 'vendor_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shopping_list_items');
    }
};
```

- [ ] **Step 4: Add models and relationships**

Create `app/Models/Vendor.php`:

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Vendor extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'location_name',
        'sort_order',
    ];

    public function shoppingListItems(): HasMany
    {
        return $this->hasMany(ShoppingListItem::class);
    }
}
```

Create `app/Models/ShoppingList.php`:

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ShoppingList extends Model
{
    protected $fillable = [
        'user_id',
        'name',
        'status',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(ShoppingListItem::class);
    }
}
```

Create `app/Models/ShoppingListItem.php`:

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ShoppingListItem extends Model
{
    public const PRIORITIES = ['urgent', 'high', 'medium', 'low'];

    protected $fillable = [
        'shopping_list_id',
        'vendor_id',
        'name',
        'notes',
        'priority',
        'is_completed',
        'completed_at',
        'sort_order',
    ];

    protected $casts = [
        'is_completed' => 'boolean',
        'completed_at' => 'datetime',
    ];

    public function shoppingList(): BelongsTo
    {
        return $this->belongsTo(ShoppingList::class);
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }
}
```

Modify `app/Models/User.php`:

```php
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
```

Add these methods inside the `User` class:

```php
public function shoppingLists(): HasMany
{
    return $this->hasMany(ShoppingList::class);
}

public function activeShoppingList(): HasOne
{
    return $this->hasOne(ShoppingList::class)->where('status', 'active');
}
```

- [ ] **Step 5: Add the active list manager**

Create `app/Services/Grocery/ShoppingListManager.php`:

```php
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
            $item->shoppingList()->where('user_id', $user->id)->exists(),
            404
        );
    }
}
```

- [ ] **Step 6: Run the domain test to verify it passes**

Run: `php artisan test tests/Feature/Grocery/ShoppingListDomainTest.php`

Expected: PASS.

- [ ] **Step 7: Commit Task 1**

Before committing, state this exact subject: `grocery: add shopping list domain`

Run:

```bash
git add app/Models app/Services/Grocery database/migrations tests/Feature/Grocery/ShoppingListDomainTest.php
git commit -m "grocery: add shopping list domain"
```

---

### Task 2: Vendor And Starter Item Seed Data

**Files:**
- Create: `database/seeders/GrocerySeeder.php`
- Modify: `database/seeders/DatabaseSeeder.php`
- Test: `tests/Feature/Grocery/GrocerySeederTest.php`

**Interfaces:**
- Consumes: `Vendor`
- Consumes: `ShoppingList`
- Consumes: `ShoppingListItem`
- Produces: global vendors with slugs `costco` and `nugget-market-west-sacramento`
- Produces: demo customer starter active list with nine starter items

- [ ] **Step 1: Write the failing seeder test**

Create `tests/Feature/Grocery/GrocerySeederTest.php`:

```php
<?php

use App\Models\User;
use Database\Seeders\DemoUserSeeder;
use Database\Seeders\GrocerySeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('grocery seeder creates starter vendors and demo shopping items', function () {
    $this->seed(RolesAndPermissionsSeeder::class);
    $this->seed(DemoUserSeeder::class);
    $this->seed(GrocerySeeder::class);

    $customer = User::where('email', 'customer@example.com')->firstOrFail();
    $list = $customer->activeShoppingList()->with('items.vendor')->firstOrFail();

    $this->assertDatabaseHas('vendors', [
        'name' => 'Costco',
        'slug' => 'costco',
    ]);

    $this->assertDatabaseHas('vendors', [
        'name' => 'Nugget Market',
        'slug' => 'nugget-market-west-sacramento',
        'location_name' => 'West Sacramento',
    ]);

    expect($list->items)->toHaveCount(9);

    $milk = $list->items->firstWhere('name', 'milk');
    expect($milk->vendor->slug)->toBe('costco');
    expect($milk->priority)->toBe('medium');

    expect($list->items->pluck('name')->all())->toContain(
        'brown sugar',
        'hamburger buns',
        'tomatoes',
        'frozen tater tots',
        'flea medicine for the cat',
        'creamer',
        'heavy whipping cream',
        'Pachamama coffee'
    );

    expect($list->items->firstWhere('name', 'Pachamama coffee')->notes)->toBe('whole bean');
});
```

- [ ] **Step 2: Run the seeder test to verify it fails**

Run: `php artisan test tests/Feature/Grocery/GrocerySeederTest.php`

Expected: FAIL because `Database\Seeders\GrocerySeeder` does not exist.

- [ ] **Step 3: Add the grocery seeder**

Create `database/seeders/GrocerySeeder.php`:

```php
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
```

- [ ] **Step 4: Register the seeder**

Modify `database/seeders/DatabaseSeeder.php` so `GrocerySeeder::class` runs immediately after `DemoUserSeeder::class`:

```php
$this->call([
    RolesAndPermissionsSeeder::class,
    DemoUserSeeder::class,
    GrocerySeeder::class,
    DeliverySubscriptionSeeder::class,
    BtcQuoteDailySeeder::class,
    Sp500QuotesSeeder::class
]);
```

- [ ] **Step 5: Run the seeder test to verify it passes**

Run: `php artisan test tests/Feature/Grocery/GrocerySeederTest.php`

Expected: PASS.

- [ ] **Step 6: Commit Task 2**

Before committing, state this exact subject: `grocery: seed starter shopping list`

Run:

```bash
git add database/seeders tests/Feature/Grocery/GrocerySeederTest.php
git commit -m "grocery: seed starter shopping list"
```

---

### Task 3: Protected Shopping List Page And Item Mutations

**Files:**
- Create: `app/Http/Controllers/ShoppingListController.php`
- Modify: `routes/web.php`
- Test: `tests/Feature/Grocery/ShoppingListActionsTest.php`

**Interfaces:**
- Consumes: `ShoppingListManager::getActiveListFor(User $user): ShoppingList`
- Consumes: `ShoppingListManager::nextSortOrder(ShoppingList $list): int`
- Consumes: `ShoppingListManager::abortUnlessItemBelongsToUser(ShoppingListItem $item, User $user): void`
- Produces: Inertia component `ShoppingList`
- Produces: route names `shopping-list.index`, `shopping-list.items.store`, `shopping-list.items.update`, `shopping-list.items.destroy`

- [ ] **Step 1: Write the failing action tests**

Create `tests/Feature/Grocery/ShoppingListActionsTest.php`:

```php
<?php

use App\Models\ShoppingList;
use App\Models\ShoppingListItem;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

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
```

- [ ] **Step 2: Run the action tests to verify they fail**

Run: `php artisan test tests/Feature/Grocery/ShoppingListActionsTest.php`

Expected: FAIL because `/shopping-list` routes do not exist.

- [ ] **Step 3: Add protected routes**

Modify `routes/web.php` imports:

```php
use App\Http\Controllers\ShoppingListController;
```

Inside the existing `Route::middleware(["auth", "verified"])->group(function () { ... });`, add:

```php
Route::get('/shopping-list', [ShoppingListController::class, 'index'])->name('shopping-list.index');
Route::post('/shopping-list/items', [ShoppingListController::class, 'store'])->name('shopping-list.items.store');
Route::patch('/shopping-list/items/{item}', [ShoppingListController::class, 'update'])->name('shopping-list.items.update');
Route::delete('/shopping-list/items/{item}', [ShoppingListController::class, 'destroy'])->name('shopping-list.items.destroy');
```

- [ ] **Step 4: Add the controller**

Create `app/Http/Controllers/ShoppingListController.php`:

```php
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
```

- [ ] **Step 5: Run the action tests to verify they pass**

Run: `php artisan test tests/Feature/Grocery/ShoppingListActionsTest.php`

Expected: PASS.

- [ ] **Step 6: Commit Task 3**

Before committing, state this exact subject: `grocery: add shopping list actions`

Run:

```bash
git add app/Http/Controllers/ShoppingListController.php routes/web.php tests/Feature/Grocery/ShoppingListActionsTest.php
git commit -m "grocery: add shopping list actions"
```

---

### Task 4: Printable Vendor Runs

**Files:**
- Create: `app/Http/Controllers/ShoppingListPrintController.php`
- Modify: `routes/web.php`
- Test: `tests/Feature/Grocery/ShoppingListPrintTest.php`

**Interfaces:**
- Consumes: `ShoppingListManager::getActiveListFor(User $user): ShoppingList`
- Produces: Inertia component `ShoppingListPrint`
- Produces: route name `shopping-list.print`
- Produces: query filter `vendor=costco`, `vendor=nugget-market-west-sacramento`, or `vendor=unassigned`

- [ ] **Step 1: Write the failing print tests**

Create `tests/Feature/Grocery/ShoppingListPrintTest.php`:

```php
<?php

use App\Models\ShoppingList;
use App\Models\ShoppingListItem;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

test('guests are redirected away from the print view', function () {
    $this->get('/shopping-list/print')->assertRedirect('/login');
});

test('print view groups open items by vendor and unassigned section', function () {
    $user = User::factory()->create();
    $costco = Vendor::create(['name' => 'Costco', 'slug' => 'costco', 'sort_order' => 10]);
    $nugget = Vendor::create(['name' => 'Nugget Market', 'slug' => 'nugget-market-west-sacramento', 'location_name' => 'West Sacramento', 'sort_order' => 20]);
    $list = ShoppingList::create(['user_id' => $user->id, 'name' => 'Household shopping list']);

    ShoppingListItem::create(['shopping_list_id' => $list->id, 'vendor_id' => $costco->id, 'name' => 'milk', 'priority' => 'high']);
    ShoppingListItem::create(['shopping_list_id' => $list->id, 'vendor_id' => $nugget->id, 'name' => 'tomatoes', 'priority' => 'medium']);
    ShoppingListItem::create(['shopping_list_id' => $list->id, 'name' => 'brown sugar', 'priority' => 'low']);
    ShoppingListItem::create(['shopping_list_id' => $list->id, 'vendor_id' => $costco->id, 'name' => 'completed item', 'priority' => 'low', 'is_completed' => true]);

    $this->actingAs($user)
        ->get('/shopping-list/print')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('ShoppingListPrint')
            ->where('title', 'Shopping runs')
            ->has('groups', 3)
            ->where('groups.0.title', 'Costco run')
            ->where('groups.0.items.0.name', 'milk')
            ->where('groups.1.title', 'Nugget Market - West Sacramento run')
            ->where('groups.1.items.0.name', 'tomatoes')
            ->where('groups.2.title', 'Unassigned items')
            ->where('groups.2.items.0.name', 'brown sugar')
            ->missing('groups.0.items.1')
        );
});

test('print view can filter to one vendor run', function () {
    $user = User::factory()->create();
    $costco = Vendor::create(['name' => 'Costco', 'slug' => 'costco']);
    $list = ShoppingList::create(['user_id' => $user->id, 'name' => 'Household shopping list']);

    ShoppingListItem::create(['shopping_list_id' => $list->id, 'vendor_id' => $costco->id, 'name' => 'milk', 'priority' => 'high']);
    ShoppingListItem::create(['shopping_list_id' => $list->id, 'name' => 'brown sugar', 'priority' => 'low']);

    $this->actingAs($user)
        ->get('/shopping-list/print?vendor=costco')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('ShoppingListPrint')
            ->where('title', 'Costco run')
            ->has('groups', 1)
            ->where('groups.0.items.0.name', 'milk')
            ->missing('groups.0.items.1')
        );
});

test('print view returns not found for invalid vendor filters', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get('/shopping-list/print?vendor=missing-store')
        ->assertNotFound();
});
```

- [ ] **Step 2: Run the print tests to verify they fail**

Run: `php artisan test tests/Feature/Grocery/ShoppingListPrintTest.php`

Expected: FAIL because `/shopping-list/print` does not exist.

- [ ] **Step 3: Add the print route**

Modify `routes/web.php` imports:

```php
use App\Http\Controllers\ShoppingListPrintController;
```

Inside the existing authenticated route group, add:

```php
Route::get('/shopping-list/print', ShoppingListPrintController::class)->name('shopping-list.print');
```

- [ ] **Step 4: Add the print controller**

Create `app/Http/Controllers/ShoppingListPrintController.php`:

```php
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
```

- [ ] **Step 5: Run the print tests to verify they pass**

Run: `php artisan test tests/Feature/Grocery/ShoppingListPrintTest.php`

Expected: PASS.

- [ ] **Step 6: Commit Task 4**

Before committing, state this exact subject: `grocery: add printable shopping runs`

Run:

```bash
git add app/Http/Controllers/ShoppingListPrintController.php routes/web.php tests/Feature/Grocery/ShoppingListPrintTest.php
git commit -m "grocery: add printable shopping runs"
```

---

### Task 5: Shopping List Vue Pages And Sidebar Navigation

**Files:**
- Create: `resources/js/pages/ShoppingList.vue`
- Create: `resources/js/pages/ShoppingListPrint.vue`
- Modify: `resources/js/components/AppSidebar.vue`
- Verify: `npm run build`

**Interfaces:**
- Consumes: `ShoppingList` page props: `list`, `vendors`, `priorities`
- Consumes: `ShoppingListPrint` page props: `title`, `groups`
- Produces: Sidebar link to `/shopping-list`
- Produces: Print links to `/shopping-list/print`, `/shopping-list/print?vendor={slug}`, and `/shopping-list/print?vendor=unassigned`

- [ ] **Step 1: Create the working list page**

Create `resources/js/pages/ShoppingList.vue` with these imports and prop contracts:

```vue
<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { Printer, ShoppingCart, Trash2 } from 'lucide-vue-next';
import { computed } from 'vue';

interface Vendor {
    id: number;
    name: string;
    slug: string;
    location_name: string | null;
}

interface ShoppingListItem {
    id: number;
    name: string;
    notes: string | null;
    priority: string;
    is_completed: boolean;
    vendor_id: number | null;
    vendor: Vendor | null;
}

const props = defineProps<{
    list: {
        id: number;
        name: string;
        items: ShoppingListItem[];
    };
    vendors: Vendor[];
    priorities: string[];
}>();
```

Use these behavior functions in the same file:

```ts
const breadcrumbs: BreadcrumbItem[] = [{ title: 'Shopping List', href: '/shopping-list' }];

const form = useForm({
    name: '',
    priority: 'medium',
    vendor_id: '',
    notes: '',
});

const openItems = computed(() => props.list.items.filter((item) => !item.is_completed));
const urgentCount = computed(() => openItems.value.filter((item) => ['urgent', 'high'].includes(item.priority)).length);

const vendorLabel = (vendor: Vendor | null): string => {
    if (!vendor) return 'Unassigned';
    return vendor.location_name ? `${vendor.name} - ${vendor.location_name}` : vendor.name;
};

const priorityClasses = (priority: string): string => {
    const classes: Record<string, string> = {
        urgent: 'border-red-200 bg-red-50 text-red-700 dark:border-red-900 dark:bg-red-950 dark:text-red-200',
        high: 'border-orange-200 bg-orange-50 text-orange-700 dark:border-orange-900 dark:bg-orange-950 dark:text-orange-200',
        medium: 'border-sky-200 bg-sky-50 text-sky-700 dark:border-sky-900 dark:bg-sky-950 dark:text-sky-200',
        low: 'border-zinc-200 bg-zinc-50 text-zinc-700 dark:border-zinc-800 dark:bg-zinc-900 dark:text-zinc-200',
    };

    return classes[priority] ?? 'border-zinc-200 bg-zinc-50 text-zinc-700';
};

const submit = () => {
    form.post(route('shopping-list.items.store'), {
        preserveScroll: true,
        onSuccess: () => form.reset('name', 'notes', 'vendor_id'),
    });
};

const updateItem = (item: ShoppingListItem, updates: Partial<ShoppingListItem>) => {
    router.patch(route('shopping-list.items.update', item.id), updates, {
        preserveScroll: true,
    });
};

const deleteItem = (item: ShoppingListItem) => {
    router.delete(route('shopping-list.items.destroy', item.id), {
        preserveScroll: true,
    });
};
```

The template must include:

```vue
<template>
    <Head title="Shopping List" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex flex-1 flex-col gap-6 p-4">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h1 class="text-2xl font-semibold tracking-tight">Shopping List</h1>
                    <p class="text-sm text-muted-foreground">{{ openItems.length }} open items, {{ urgentCount }} urgent or high priority</p>
                </div>
                <Button as-child variant="outline">
                    <Link :href="route('shopping-list.print')">
                        <Printer class="mr-2 size-4" />
                        Print runs
                    </Link>
                </Button>
            </div>

            <Card>
                <CardHeader>
                    <CardTitle>Add item</CardTitle>
                    <CardDescription>Assign a priority and optional store.</CardDescription>
                </CardHeader>
                <CardContent>
                    <form class="grid gap-4 md:grid-cols-[minmax(0,1.5fr)_160px_220px_minmax(0,1fr)_auto]" @submit.prevent="submit">
                        <div class="space-y-2">
                            <Label for="item-name">Item</Label>
                            <Input id="item-name" v-model="form.name" />
                            <InputError :message="form.errors.name" />
                        </div>
                        <div class="space-y-2">
                            <Label for="item-priority">Priority</Label>
                            <select id="item-priority" v-model="form.priority" class="h-9 w-full rounded-md border border-input bg-background px-3 text-sm">
                                <option v-for="priority in priorities" :key="priority" :value="priority">{{ priority }}</option>
                            </select>
                            <InputError :message="form.errors.priority" />
                        </div>
                        <div class="space-y-2">
                            <Label for="item-vendor">Store</Label>
                            <select id="item-vendor" v-model="form.vendor_id" class="h-9 w-full rounded-md border border-input bg-background px-3 text-sm">
                                <option value="">Unassigned</option>
                                <option v-for="vendor in vendors" :key="vendor.id" :value="vendor.id">{{ vendorLabel(vendor) }}</option>
                            </select>
                            <InputError :message="form.errors.vendor_id" />
                        </div>
                        <div class="space-y-2">
                            <Label for="item-notes">Notes</Label>
                            <Input id="item-notes" v-model="form.notes" />
                            <InputError :message="form.errors.notes" />
                        </div>
                        <div class="flex items-end">
                            <Button type="submit" :disabled="form.processing">
                                <ShoppingCart class="mr-2 size-4" />
                                Add
                            </Button>
                        </div>
                    </form>
                </CardContent>
            </Card>
        </div>
    </AppLayout>
</template>
```

After that template block, add the item list markup in the same `<div class="flex flex-1...">`, below the add-item card:

```vue
<Card>
    <CardHeader>
        <CardTitle>{{ list.name }}</CardTitle>
        <CardDescription>Update priorities, stores, and completion state.</CardDescription>
    </CardHeader>
    <CardContent>
        <div class="divide-y rounded-md border">
            <div v-for="item in list.items" :key="item.id" class="grid gap-3 p-4 md:grid-cols-[auto_minmax(0,1fr)_150px_220px_auto] md:items-center" :class="{ 'bg-muted/40 text-muted-foreground': item.is_completed }">
                <Checkbox :model-value="item.is_completed" @update:model-value="(value) => updateItem(item, { is_completed: Boolean(value) })" />
                <div class="min-w-0">
                    <div class="font-medium" :class="{ 'line-through': item.is_completed }">{{ item.name }}</div>
                    <div v-if="item.notes" class="text-sm text-muted-foreground">{{ item.notes }}</div>
                </div>
                <select :value="item.priority" class="h-9 rounded-md border border-input bg-background px-3 text-sm" @change="(event) => updateItem(item, { priority: (event.target as HTMLSelectElement).value })">
                    <option v-for="priority in priorities" :key="priority" :value="priority">{{ priority }}</option>
                </select>
                <select :value="item.vendor_id ?? ''" class="h-9 rounded-md border border-input bg-background px-3 text-sm" @change="(event) => updateItem(item, { vendor_id: (event.target as HTMLSelectElement).value ? Number((event.target as HTMLSelectElement).value) : null })">
                    <option value="">Unassigned</option>
                    <option v-for="vendor in vendors" :key="vendor.id" :value="vendor.id">{{ vendorLabel(vendor) }}</option>
                </select>
                <div class="flex items-center justify-between gap-2">
                    <span class="rounded-md border px-2 py-1 text-xs font-medium" :class="priorityClasses(item.priority)">{{ item.priority }}</span>
                    <Button size="icon" variant="ghost" @click="deleteItem(item)">
                        <Trash2 class="size-4" />
                        <span class="sr-only">Delete {{ item.name }}</span>
                    </Button>
                </div>
            </div>
            <div v-if="list.items.length === 0" class="p-6 text-sm text-muted-foreground">No shopping items yet.</div>
        </div>
    </CardContent>
</Card>
```

- [ ] **Step 2: Create the print page**

Create `resources/js/pages/ShoppingListPrint.vue`:

```vue
<script setup lang="ts">
import { Button } from '@/components/ui/button';
import { Head, Link } from '@inertiajs/vue3';
import { ArrowLeft, Printer } from 'lucide-vue-next';

interface PrintItem {
    id: number;
    name: string;
    notes: string | null;
    priority: string;
}

interface PrintGroup {
    title: string;
    slug: string | null;
    items: PrintItem[];
}

defineProps<{
    title: string;
    groups: PrintGroup[];
}>();
</script>

<template>
    <Head :title="title" />

    <main class="min-h-screen bg-white p-6 text-zinc-950 print:p-0">
        <div class="mx-auto max-w-3xl space-y-6">
            <div class="flex items-center justify-between gap-4 print:hidden">
                <Button as-child variant="outline">
                    <Link :href="route('shopping-list.index')">
                        <ArrowLeft class="mr-2 size-4" />
                        Back
                    </Link>
                </Button>
                <Button @click="window.print()">
                    <Printer class="mr-2 size-4" />
                    Print
                </Button>
            </div>

            <header class="border-b pb-4">
                <h1 class="text-3xl font-semibold tracking-tight">{{ title }}</h1>
            </header>

            <section v-for="group in groups" :key="group.slug ?? 'unassigned'" class="break-inside-avoid space-y-3">
                <h2 class="text-xl font-semibold">{{ group.title }}</h2>
                <ul v-if="group.items.length" class="space-y-2">
                    <li v-for="item in group.items" :key="item.id" class="flex gap-3 border-b pb-2">
                        <span class="mt-1 size-4 rounded-sm border border-zinc-500"></span>
                        <div>
                            <div class="font-medium">{{ item.name }} <span class="text-xs uppercase text-zinc-500">{{ item.priority }}</span></div>
                            <div v-if="item.notes" class="text-sm text-zinc-600">{{ item.notes }}</div>
                        </div>
                    </li>
                </ul>
                <p v-else class="text-sm text-zinc-500">No open items for this run.</p>
            </section>
        </div>
    </main>
</template>
```

- [ ] **Step 3: Add the sidebar navigation link**

Modify `resources/js/components/AppSidebar.vue` imports:

```ts
import {BellIcon, BookOpen, Folder, LayoutGrid, Calendar, Leaf, ShoppingCart} from 'lucide-vue-next';
```

Add this object immediately after Dashboard in `mainNavItems`:

```ts
{
    title: 'Shopping List',
    href: '/shopping-list',
    icon: ShoppingCart,
},
```

- [ ] **Step 4: Run the frontend build**

Run: `npm run build`

Expected: PASS.

- [ ] **Step 5: Commit Task 5**

Before committing, state this exact subject: `grocery: add shopping list interface`

Run:

```bash
git add resources/js/pages/ShoppingList.vue resources/js/pages/ShoppingListPrint.vue resources/js/components/AppSidebar.vue
git commit -m "grocery: add shopping list interface"
```

---

### Task 6: Full Verification And Cleanup

**Files:**
- Modify only files that fail verification.
- Verify: all grocery feature tests, existing dashboard test, frontend production build.

**Interfaces:**
- Consumes all routes, models, controllers, seeders, and Vue pages from Tasks 1-5.
- Produces a clean branch ready for user review.

- [ ] **Step 1: Run all grocery feature tests**

Run:

```bash
php artisan test tests/Feature/Grocery
```

Expected: PASS.

- [ ] **Step 2: Run the existing dashboard feature test**

Run:

```bash
php artisan test tests/Feature/DashboardTest.php
```

Expected: PASS.

- [ ] **Step 3: Run the frontend production build**

Run:

```bash
npm run build
```

Expected: PASS.

- [ ] **Step 4: Run git diff review**

Run:

```bash
git status --short
git diff --stat HEAD
```

Expected: only intentional grocery MVP changes are present.

- [ ] **Step 5: Commit verification fixes**

If Step 1, Step 2, or Step 3 required code changes, commit them.

Before committing, state this exact subject: `grocery: polish shopping list mvp`

Run:

```bash
git add app database resources routes tests
git commit -m "grocery: polish shopping list mvp"
```

If no code changes were required, do not create an empty commit.

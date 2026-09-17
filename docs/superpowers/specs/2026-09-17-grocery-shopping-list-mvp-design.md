# Grocery Shopping List MVP Design

Date: 2026-09-17

## Purpose

Lifehack is pivoting from a finance-first demo into a household grocery and meal planning app. Financial graphs should remain available, but the first new product slice is a login-protected shopping list workflow.

The MVP should support one active household shopping list per user, optional vendor assignment, item priority, completion tracking, and printable vendor-specific runs such as "Costco run" and "Nugget Market run".

## Goals

- Keep all grocery UI behind authenticated and verified app routes.
- Create one active database-backed shopping list for the current user.
- Seed the first two vendors: Costco and Nugget Market - West Sacramento.
- Seed the starter shopping items supplied by the user.
- Let users add items, edit priority, optionally assign a vendor, and mark items complete.
- Generate printable store runs from the active list by grouping items by vendor.
- Preserve the existing financial ratio graph as a secondary app area.

## Non-Goals

- Recipes, meal plans, pantry inventory, household sharing, and vendor pricing are not part of this slice.
- Multiple manually managed shopping lists are not part of the MVP.
- A full master product catalog is not part of the MVP, though the data model should leave room for one later.
- Vendor-specific aisle sorting, price comparison, and inventory sync are not part of the MVP.

## User Experience

### Protected Shopping List Page

The main page lives at `/shopping-list` inside the existing `auth` and `verified` route group. It is the working surface for the active list.

The page should include:

- An add-item form with item name, priority, optional vendor, and optional notes.
- A summary area showing open item count, urgent/high count, and count by vendor.
- A list of items with quick controls for completion, priority, vendor, and notes.
- Clear visual treatment for completed items without deleting them.
- Links or buttons to printable vendor runs.

The starter items are:

- brown sugar
- hamburger buns
- tomatoes
- frozen tater tots
- flea medicine for the cat
- milk
- creamer
- heavy whipping cream
- Pachamama coffee, whole bean

The starter vendor assignment should be conservative. Milk should start assigned to Costco because the user explicitly mentioned that preference. Other items can start unassigned unless implementation work uncovers an explicit preference.

### Printable Vendor Runs

The print view lives at `/shopping-list/print` and is also login-protected. It can accept an optional vendor filter, such as `/shopping-list/print?vendor=costco`, while still being generated from the one active list.

The print view should be ink-friendly and focused:

- Page title such as "Costco run", "Nugget Market run", or "Unassigned items".
- Unchecked items first.
- Priority labels visible for each item.
- Notes visible when present.
- Completed items hidden by default.
- A print button that calls `window.print()`.

When no vendor filter is present, the page may show sections for Costco, Nugget Market, and Unassigned items.

## Navigation

Add a primary sidebar item for "Shopping List". The existing ratio graph remains accessible in the protected app. It can keep the current "Ratio Graph" label for the MVP, or be renamed later as part of a broader information architecture pass.

## Data Model

### `vendors`

- `id`
- `name`
- `slug`
- `location_name`, nullable
- `sort_order`
- timestamps

Seed records:

- `Costco`
- `Nugget Market` with `location_name` of `West Sacramento`

### `shopping_lists`

- `id`
- `user_id`
- `name`
- `status`, default `active`
- timestamps

For the MVP, each user has one active list named "Household shopping list". Later, this can be adapted to a household model or multiple named lists.

### `shopping_list_items`

- `id`
- `shopping_list_id`
- `vendor_id`, nullable
- `name`
- `notes`, nullable
- `priority`, one of `urgent`, `high`, `medium`, `low`
- `is_completed`
- `completed_at`, nullable
- `sort_order`
- timestamps

The item table intentionally stores the item name directly. A future catalog can be introduced with an optional `catalog_item_id` or migration path once pantry and recipes exist.

## Backend Design

Add normal Laravel models:

- `Vendor`
- `ShoppingList`
- `ShoppingListItem`

Add controllers:

- `ShoppingListController` for the working list page and item mutations.
- `ShoppingListPrintController` if the print page is clearer as a separate controller.

The controller layer should always resolve the active list for the authenticated user. If the user does not have one yet, it should create it or rely on a small service/helper that creates it consistently.

Expected routes:

- `GET /shopping-list`
- `POST /shopping-list/items`
- `PATCH /shopping-list/items/{item}`
- `DELETE /shopping-list/items/{item}`
- `GET /shopping-list/print`

All routes must be inside the existing `auth` and `verified` middleware group.

## Authorization And Validation

Guests should be redirected to login for every grocery page or mutation route.

Every item mutation must verify that the item belongs to the authenticated user's active list. Cross-user item access should return a not found or forbidden response.

Validation rules:

- `name` is required, trimmed, and length-limited.
- `priority` must be one of `urgent`, `high`, `medium`, or `low`.
- `vendor_id` may be null, but must reference an existing vendor when present.
- `notes` may be null and should be length-limited.
- `is_completed` is boolean when submitted.

When an item is marked complete, set `completed_at`. When it is reopened, clear `completed_at`.

## Frontend Design

Use the existing Inertia + Vue + Tailwind component patterns.

Add a `ShoppingList.vue` page for the working list and a print-focused `ShoppingListPrint.vue` page. The working page should favor compact, repeated-action UI over marketing-style layout.

Suggested controls:

- Text input for adding an item.
- Select/menu controls for priority and vendor.
- Checkbox for completion.
- Icon buttons for print and delete where appropriate.
- Priority labels with restrained color cues.

The print page should use minimal chrome and print-specific CSS. It should avoid the sidebar layout if that makes printed output noisy.

## Data Flow

1. User opens `/shopping-list`.
2. Laravel loads or creates the user's active list.
3. Controller renders the Inertia page with vendors and list items.
4. User adds, updates, completes, or deletes items through form submissions.
5. Controller validates input, verifies ownership, mutates the database, then redirects back with flash state.
6. Printable views read from the same active list and group items by vendor.

## Error Handling

Validation errors should appear near the relevant form controls using existing Inertia validation behavior.

If a requested vendor slug does not exist for the print page, return a 404. A valid vendor with no items should show an empty run.

If a user has no active list, create one automatically so the page is immediately usable.

## Testing

Feature tests should cover:

- Guests are redirected away from `/shopping-list`.
- Authenticated users can view `/shopping-list`.
- Visiting the page creates or loads the active list.
- Seeded vendors exist.
- Starter items are seeded for the demo user created by the existing seeders.
- Authenticated users can create an item.
- Users can update priority and vendor.
- Users can complete and reopen an item.
- Users cannot update another user's item.
- Authenticated users can view the print page.
- Vendor-filtered print views include only matching open items.

Frontend verification should include:

- `npm run build`
- Relevant Laravel/Pest feature tests

## Implementation Notes

Seeder placement can follow the repository's existing `DatabaseSeeder` pattern. Vendors are global seed data and should be safe to seed repeatedly without duplicates. The starter list and starter items should be attached to the demo user created by the existing seeders. For newly registered users, the app creates an empty active list when they first visit `/shopping-list`.

The existing financial ratio graph should not be removed. Navigation may be cleaned up during implementation only where needed to make the new Shopping List page discoverable.

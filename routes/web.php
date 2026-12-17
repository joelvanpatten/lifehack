<?php

use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\AlphaVantageController;
use App\Http\Controllers\TestController;
use App\Http\Controllers\QuoteController;
use App\Http\Controllers\RatioGraphController;
use App\Http\Controllers\ShoppingListController;
use App\Http\Controllers\ShoppingListPrintController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Spatie\Permission\Middleware\RoleMiddleware;

Route::get("/", function () {
    // return Inertia::render("Welcome");
    return Inertia::render("Home");
})->name("home");

Route::middleware(["auth", "verified"])->group(function () {
    Route::get("dashboard", function () {
        return Inertia::render("Dashboard");
    })->name("dashboard");
    Route::get("/finntest", [TestController::class, "test"]);
    Route::get("/fin-dashboard", [TestController::class, "financialDashboard"]);
    Route::get("/ratio-graph", [RatioGraphController::class, "show"])->name("ratio.graph");
    Route::get("/alpha-show", [AlphaVantageController::class, "show"])->name("alpha.show");
    // Disabled to protect the AlphaVantage quota; uncomment for manual API testing.
    // Route::get("/alpha-test/{symbol?}", [AlphaVantageController::class, "test"])->name("alpha.test");
    Route::get("/quote/{provider}/{symbol}", [QuoteController::class, "getQuote"])->name("quote.get");
    Route::get("/notifications", function () {
        return Inertia::render("Notifications");
    })->name("notifications");
    Route::get("/calendar", function () {
        return Inertia::render("Calendar");
    })->name("calendar");
    Route::get("/brand-examples", function () {
        return Inertia::render("BrandExamples");
    })->name("brand-examples");
    Route::get('/shopping-list', [ShoppingListController::class, 'index'])->name('shopping-list.index');
    Route::post('/shopping-list/lists', [ShoppingListController::class, 'storeList'])->name('shopping-list.lists.store');
    Route::get('/shopping-list/lists/{list}', [ShoppingListController::class, 'show'])->name('shopping-list.show');
    Route::get('/shopping-list/lists/{list}/edit', [ShoppingListController::class, 'edit'])->name('shopping-list.edit');
    Route::patch('/shopping-list/lists/{list}', [ShoppingListController::class, 'updateList'])->name('shopping-list.lists.update');
    Route::delete('/shopping-list/lists/{list}', [ShoppingListController::class, 'destroyList'])->name('shopping-list.lists.destroy');
    Route::post('/shopping-list/lists/{list}/clone', [ShoppingListController::class, 'cloneList'])->name('shopping-list.lists.clone');
    Route::get('/shopping-list/print', ShoppingListPrintController::class)->name('shopping-list.print');
    Route::get('/shopping-list/lists/{list}/print', ShoppingListPrintController::class)->name('shopping-list.lists.print');
    Route::post('/shopping-list/lists/{list}/items', [ShoppingListController::class, 'store'])->name('shopping-list.items.store');
    Route::post('/shopping-list/lists/{list}/items/bulk', [ShoppingListController::class, 'bulkItems'])->name('shopping-list.items.bulk');
    Route::patch('/shopping-list/items/{item}', [ShoppingListController::class, 'update'])->name('shopping-list.items.update');
    Route::post('/shopping-list/items/{item}/transfer', [ShoppingListController::class, 'transfer'])->name('shopping-list.items.transfer');
    Route::delete('/shopping-list/items/{item}', [ShoppingListController::class, 'destroy'])->name('shopping-list.items.destroy');
});

Route::get("test", [TestController::class, "test"]);
Route::get("test/success", [TestController::class, "testSuccess"]);
Route::get("test/error", [TestController::class, "testError"]);
Route::get("test/info", [TestController::class, "testInfo"]);
Route::get("test/warning", [TestController::class, "testWarning"]);

require __DIR__."/settings.php";
require __DIR__."/auth.php";


Route::middleware(["auth:sanctum", RoleMiddleware::class . ":admin"])->group(function () {
    // Example admin-only route
    Route::get("/admin/dashboard", [AdminDashboardController::class, "index"])->name("admin.dashboard");
    // Route::get("/admin/dashboard", function () {
    //     return Inertia::render("Admin/Dashboard");
    // })->name("admin.dashboard");
});

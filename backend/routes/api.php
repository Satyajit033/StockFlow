<?php

use App\Http\Controllers\Auth\AuthController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes — StockFlow
|--------------------------------------------------------------------------
|
| Route groups:
|   /api/auth/*         — Public authentication endpoints
|   /api/admin/*        — ADMIN only
|   /api/staff/*        — STAFF (and ADMIN for some)
|   /api/products        — Public product listing
|   /api/cart, /api/checkout, /api/orders — CUSTOMER
|
*/

// ── Public: Auth ──────────────────────────────────────────────────────────────
Route::prefix('auth')->group(function () {
    Route::post('/register', [AuthController::class, 'register'])->name('auth.register');
    Route::post('/login',    [AuthController::class, 'login'])->name('auth.login');

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/logout', [AuthController::class, 'logout'])->name('auth.logout');
        Route::get('/me',      [AuthController::class, 'me'])->name('auth.me');
    });
});

// ── Public: Products & Categories (Customer storefront) ────────────────────────
Route::get('/products',          [\App\Http\Controllers\Customer\ProductController::class, 'index'])->name('products.index');
Route::get('/products/{product}',[\App\Http\Controllers\Customer\ProductController::class, 'show'])->name('products.show');
Route::get('/categories',        [\App\Http\Controllers\Customer\ProductController::class, 'categories'])->name('categories.index');

// ── Authenticated routes ───────────────────────────────────────────────────────
Route::middleware('auth:sanctum')->group(function () {

    // ── Customer: Cart ────────────────────────────────────────────────────────
    Route::middleware('role:customer')->prefix('cart')->group(function () {
        Route::get('/',             [\App\Http\Controllers\Customer\CartController::class, 'index'])->name('cart.index');
        Route::post('/items',       [\App\Http\Controllers\Customer\CartController::class, 'addItem'])->name('cart.add');
        Route::patch('/items/{cartItem}', [\App\Http\Controllers\Customer\CartController::class, 'updateItem'])->name('cart.update');
        Route::delete('/items/{cartItem}', [\App\Http\Controllers\Customer\CartController::class, 'removeItem'])->name('cart.remove');
        Route::delete('/',          [\App\Http\Controllers\Customer\CartController::class, 'clear'])->name('cart.clear');
    });

    // ── Customer: Checkout ────────────────────────────────────────────────────
    Route::middleware('role:customer')->post('/checkout', [\App\Http\Controllers\Customer\CheckoutController::class, 'checkout'])->name('checkout');

    // ── Customer: Discount Validation ─────────────────────────────────────────
    Route::middleware('role:customer')->post('/discounts/validate', [\App\Http\Controllers\Customer\DiscountValidationController::class, 'validate'])->name('discounts.validate');

    // ── Customer: Own Orders ──────────────────────────────────────────────────
    Route::middleware('role:customer')->prefix('orders')->group(function () {
        Route::get('/',          [\App\Http\Controllers\Customer\OrderController::class, 'index'])->name('customer.orders.index');
        Route::get('/{order}',   [\App\Http\Controllers\Customer\OrderController::class, 'show'])->name('customer.orders.show');
        Route::post('/{order}/cancel', [\App\Http\Controllers\Customer\OrderController::class, 'cancel'])->name('customer.orders.cancel');
    });

    // ── Customer: Profile ─────────────────────────────────────────────────────
    Route::middleware('role:customer')->prefix('profile')->group(function () {
        Route::get('/',  [\App\Http\Controllers\Customer\ProfileController::class, 'show'])->name('profile.show');
        Route::put('/',  [\App\Http\Controllers\Customer\ProfileController::class, 'update'])->name('profile.update');
    });

    // ── STAFF routes ───────────────────────────────────────────────────────────
    Route::middleware('role:staff,admin')->prefix('staff')->group(function () {
        Route::get('/dashboard', [\App\Http\Controllers\Staff\DashboardController::class, 'index'])->name('staff.dashboard');

        // Staff Orders
        Route::get('/orders',                  [\App\Http\Controllers\Staff\OrderController::class, 'index'])->name('staff.orders.index');
        Route::get('/orders/{order}',          [\App\Http\Controllers\Staff\OrderController::class, 'show'])->name('staff.orders.show');
        Route::patch('/orders/{order}/status', [\App\Http\Controllers\Staff\OrderController::class, 'updateStatus'])->name('staff.orders.status');
        Route::post('/orders/{order}/cancel',  [\App\Http\Controllers\Staff\OrderController::class, 'cancel'])->name('staff.orders.cancel');

        // Staff Inventory
        Route::get('/inventory',          [\App\Http\Controllers\Staff\InventoryController::class, 'index'])->name('staff.inventory.index');
        Route::post('/inventory/stock-in', [\App\Http\Controllers\Staff\InventoryController::class, 'stockIn'])->name('staff.inventory.stock-in');
        Route::get('/low-stock',          [\App\Http\Controllers\Staff\InventoryController::class, 'lowStock'])->name('staff.inventory.low-stock');

        // Staff Stock Movements
        Route::get('/stock-movements', [\App\Http\Controllers\Staff\StockMovementController::class, 'index'])->name('staff.movements.index');

        // Staff Reports
        Route::get('/reports', [\App\Http\Controllers\Staff\ReportController::class, 'index'])->name('staff.reports');
    });

    // ── ADMIN routes ───────────────────────────────────────────────────────────
    Route::middleware('role:admin')->prefix('admin')->group(function () {
        Route::get('/dashboard', [\App\Http\Controllers\Admin\DashboardController::class, 'index'])->name('admin.dashboard');

        // Products
        Route::apiResource('products',   \App\Http\Controllers\Admin\ProductController::class);
        Route::patch('products/{product}/toggle-status', [\App\Http\Controllers\Admin\ProductController::class, 'toggleStatus'])->name('admin.products.toggle');
        Route::post('products/{product}/images',                      [\App\Http\Controllers\Admin\ProductController::class, 'uploadImages'])->name('admin.products.images.upload');
        Route::delete('products/{product}/images/{image}',            [\App\Http\Controllers\Admin\ProductController::class, 'deleteImage'])->name('admin.products.images.delete');

        // Categories
        Route::apiResource('categories', \App\Http\Controllers\Admin\CategoryController::class);
        Route::patch('categories/{category}/toggle-status', [\App\Http\Controllers\Admin\CategoryController::class, 'toggleStatus'])->name('admin.categories.toggle');

        // Inventory
        Route::get('/inventory',           [\App\Http\Controllers\Admin\InventoryController::class, 'index'])->name('admin.inventory.index');
        Route::post('/inventory/stock-in', [\App\Http\Controllers\Admin\InventoryController::class, 'stockIn'])->name('admin.inventory.stock-in');
        Route::post('/inventory/adjust',   [\App\Http\Controllers\Admin\InventoryController::class, 'adjust'])->name('admin.inventory.adjust');
        Route::get('/inventory/{product}/movements', [\App\Http\Controllers\Admin\InventoryController::class, 'movements'])->name('admin.inventory.movements');

        // Stock Movements
        Route::get('/stock-movements', [\App\Http\Controllers\Admin\StockMovementController::class, 'index'])->name('admin.movements.index');

        // Orders
        Route::get('/orders',                  [\App\Http\Controllers\Admin\OrderController::class, 'index'])->name('admin.orders.index');
        Route::get('/orders/{order}',          [\App\Http\Controllers\Admin\OrderController::class, 'show'])->name('admin.orders.show');
        Route::patch('/orders/{order}/status', [\App\Http\Controllers\Admin\OrderController::class, 'updateStatus'])->name('admin.orders.status');
        Route::post('/orders/{order}/cancel',  [\App\Http\Controllers\Admin\OrderController::class, 'cancel'])->name('admin.orders.cancel');

        // Customers
        Route::get('/customers',                         [\App\Http\Controllers\Admin\CustomerController::class, 'index'])->name('admin.customers.index');
        Route::get('/customers/{user}',                  [\App\Http\Controllers\Admin\CustomerController::class, 'show'])->name('admin.customers.show');
        Route::patch('/customers/{user}/toggle-status',  [\App\Http\Controllers\Admin\CustomerController::class, 'toggleStatus'])->name('admin.customers.toggle');

        // Discounts
        Route::apiResource('discounts', \App\Http\Controllers\Admin\DiscountController::class);
        Route::patch('discounts/{discount}/toggle-status', [\App\Http\Controllers\Admin\DiscountController::class, 'toggleStatus'])->name('admin.discounts.toggle');

        // Staff Management
        Route::get('/staff',                        [\App\Http\Controllers\Admin\StaffController::class, 'index'])->name('admin.staff.index');
        Route::post('/staff',                       [\App\Http\Controllers\Admin\StaffController::class, 'store'])->name('admin.staff.store');
        Route::get('/staff/{user}',                 [\App\Http\Controllers\Admin\StaffController::class, 'show'])->name('admin.staff.show');
        Route::put('/staff/{user}',                 [\App\Http\Controllers\Admin\StaffController::class, 'update'])->name('admin.staff.update');
        Route::patch('/staff/{user}/toggle-status', [\App\Http\Controllers\Admin\StaffController::class, 'toggleStatus'])->name('admin.staff.toggle');

        // Reports
        Route::get('/reports/sales',     [\App\Http\Controllers\Admin\ReportController::class, 'sales'])->name('admin.reports.sales');
        Route::get('/reports/inventory', [\App\Http\Controllers\Admin\ReportController::class, 'inventory'])->name('admin.reports.inventory');
        Route::get('/reports/products',  [\App\Http\Controllers\Admin\ReportController::class, 'products'])->name('admin.reports.products');
        Route::get('/reports/customers', [\App\Http\Controllers\Admin\ReportController::class, 'customers'])->name('admin.reports.customers');

        // Activity Logs
        Route::get('/activity-logs', [\App\Http\Controllers\Admin\ActivityLogController::class, 'index'])->name('admin.logs.index');

        // Settings
        Route::get('/settings',  [\App\Http\Controllers\Admin\SettingController::class, 'index'])->name('admin.settings.index');
        Route::put('/settings',  [\App\Http\Controllers\Admin\SettingController::class, 'update'])->name('admin.settings.update');
    });
});

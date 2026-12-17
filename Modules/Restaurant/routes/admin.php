<?php

use Modules\Restaurant\Http\Controllers\Admin\AssistantController;
use Modules\Restaurant\Http\Controllers\Admin\AuthController;
use Modules\Restaurant\Http\Controllers\Admin\BillingController;
use Modules\Restaurant\Http\Controllers\Admin\CustomerController;
use Modules\Restaurant\Http\Controllers\Admin\DashboardController;
use Modules\Restaurant\Http\Controllers\Admin\InventoryController;
use Modules\Restaurant\Http\Controllers\Admin\KitchenController;
use Modules\Restaurant\Http\Controllers\Admin\MenuCategoryController;
use Modules\Restaurant\Http\Controllers\Admin\OrderController;
use Modules\Restaurant\Http\Controllers\Admin\PurchaseOrderController;
use Modules\Restaurant\Http\Controllers\Admin\ReferralController;
use Modules\Restaurant\Http\Controllers\Admin\SupplierController;
use Modules\Restaurant\Http\Controllers\Admin\TableController;
use Modules\Restaurant\Http\Controllers\Admin\MenuController;
use Modules\Restaurant\Http\Controllers\Admin\MessageController;
use Modules\Restaurant\Http\Controllers\Admin\MobileAppController;
use Modules\Restaurant\Http\Controllers\Admin\NavMenuItemController;
use Modules\Restaurant\Http\Controllers\Admin\ProfileController;
use Modules\Restaurant\Http\Controllers\Admin\ReportController;
use Modules\Restaurant\Http\Controllers\Admin\SearchController;
use Modules\Restaurant\Http\Controllers\Admin\SettingController;
use Modules\Restaurant\Http\Controllers\Admin\SubscriptionController;
use Modules\Restaurant\Http\Controllers\Admin\RoleController;
use Modules\Restaurant\Http\Controllers\Admin\UserController;
use Modules\Restaurant\Http\Controllers\Admin\VerifyEmailController;
use Modules\Restaurant\Http\Middleware\EnsureOwnerEmailVerified;
use Modules\Restaurant\Http\Middleware\EnsureSubscriptionActive;
use Modules\Restaurant\Http\Middleware\EnsureSubscriptionChosen;
use Illuminate\Support\Facades\Route;

// Owner email verification and logout work before the email is verified or a plan is chosen.
Route::withoutMiddleware([EnsureOwnerEmailVerified::class, EnsureSubscriptionChosen::class, EnsureSubscriptionActive::class])->group(function () {
    Route::post('logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('verify-email', [VerifyEmailController::class, 'show'])->name('verify_email.show');
    Route::post('verify-email', [VerifyEmailController::class, 'verify'])->middleware('throttle:10,1')->name('verify_email.verify');
    Route::post('verify-email/resend', [VerifyEmailController::class, 'resend'])->middleware('throttle:5,1')->name('verify_email.resend');
});

Route::withoutMiddleware([EnsureSubscriptionChosen::class, EnsureSubscriptionActive::class])->group(function () {

    Route::get('subscription/choose', [SubscriptionController::class, 'choose'])->name('subscription.choose');
    Route::post('subscription/choose', [SubscriptionController::class, 'store'])->name('subscription.store');
    // Balance & top-up stay open when the subscription has run out (that's how it starts again).
    Route::middleware('permission:users.manage')->group(function () {
        Route::get('subscription/top-up', [SubscriptionController::class, 'topup'])->name('subscription.topup');
        Route::post('subscription/top-up', [SubscriptionController::class, 'storeTopup'])->middleware('throttle:10,1')->name('subscription.topup.store');
        // Where Khalti / eSewa send the person back; balance is added only after the gateway confirms.
        Route::get('subscription/top-up/khalti/return', [SubscriptionController::class, 'khaltiReturn'])->name('subscription.topup.khalti.return');
        Route::get('subscription/top-up/esewa/success', [SubscriptionController::class, 'esewaSuccess'])->name('subscription.topup.esewa.success');
        Route::get('subscription/top-up/esewa/failure', [SubscriptionController::class, 'esewaFailure'])->name('subscription.topup.esewa.failure');

        // Refer & Earn: add client restaurants, earn a bonus on each of their top-ups.
        Route::get('subscription/refer-and-earn', [ReferralController::class, 'index'])->name('subscription.referrals.index');
        Route::post('subscription/refer-and-earn', [ReferralController::class, 'store'])->middleware('throttle:10,1')->name('subscription.referrals.store');
        Route::post('subscription/refer-and-earn/to-balance', [ReferralController::class, 'moveToBalance'])->middleware('throttle:10,1')->name('subscription.referrals.to_balance');
        Route::post('subscription/refer-and-earn/withdraw', [ReferralController::class, 'withdraw'])->middleware('throttle:5,1')->name('subscription.referrals.withdraw');
    });
});

// AI chat support (floating chat button). Every signed-in person; data look-ups follow their own permissions.
Route::post('assistant/chat', [AssistantController::class, 'chat'])
    ->middleware('throttle:' . config('restaurant.assistant.per_minute', 10) . ',1')->name('assistant.chat');

Route::get('profile', [ProfileController::class, 'index'])->name('profile.index');
Route::put('profile', [ProfileController::class, 'update'])->name('profile.update');
Route::put('profile/password', [ProfileController::class, 'updatePassword'])->name('profile.update_password');

Route::middleware('permission:dashboard.view')->group(function () {
    Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard.index');
});

// Table floor-plan management
Route::middleware('permission:tables.manage')->group(function () {
    Route::get('tables', [TableController::class, 'index'])->name('table.index');
    Route::post('tables', [TableController::class, 'store'])->name('table.store');
    Route::put('tables/{table}', [TableController::class, 'update'])->name('table.update');
    Route::delete('tables/{table}', [TableController::class, 'destroy'])->name('table.destroy');
    Route::patch('tables/{table}/status', [TableController::class, 'updateTableStatus'])->name('table.status');

    // Bookings
    Route::post('bookings', [TableController::class, 'storeBooking'])->name('booking.store');
    Route::patch('bookings/{booking}/status', [TableController::class, 'updateBookingStatus'])->name('booking.status');
    Route::delete('bookings/{booking}', [TableController::class, 'destroyBooking'])->name('booking.destroy');

    // Messages from the website's Contact page
    Route::get('messages', [MessageController::class, 'index'])->name('message.index');
    Route::patch('messages/{message}/read', [MessageController::class, 'read'])->name('message.read');
    Route::delete('messages/{message}', [MessageController::class, 'destroy'])->name('message.destroy');

    // Rooms
    Route::post('rooms', [TableController::class, 'storeRoom'])->name('room.store');
    Route::put('rooms/{room}', [TableController::class, 'updateRoom'])->name('room.update');
    Route::post('rooms/{room}/photo', [TableController::class, 'uploadRoomPhoto'])->name('room.photo');
    Route::delete('rooms/{room}', [TableController::class, 'destroyRoom'])->name('room.destroy');

    // Table photos (multiple)
    Route::post('tables/{table}/photos', [TableController::class, 'storeTablePhotos'])->name('table.photos.store');
    Route::delete('table-photos/{tablePhoto}', [TableController::class, 'destroyTablePhoto'])->name('table.photo.destroy');

    // Chairs
    Route::post('chairs', [TableController::class, 'storeChair'])->name('chair.store');
    Route::delete('chairs/{chair}', [TableController::class, 'destroyChair'])->name('chair.destroy');
});

// Header search: the controller only returns what the person may open.
Route::get('search', SearchController::class)->name('search');

Route::middleware('permission:orders.manage')->group(function () {
    Route::get('orders', [OrderController::class, 'index'])->name('order.index');
    Route::post('orders', [OrderController::class, 'store'])->name('order.store');
    Route::get('orders/{order}', [OrderController::class, 'show'])->name('order.show');
    Route::patch('orders/{order}/status', [OrderController::class, 'updateStatus'])->name('order.status');
    Route::delete('orders/{order}', [OrderController::class, 'destroy'])->name('order.destroy');
});

Route::middleware('permission:kitchen.manage')->group(function () {
    Route::get('kitchen', [KitchenController::class, 'index'])->name('kitchen.index');
    Route::post('kitchen/orders', [KitchenController::class, 'store'])->name('kitchen.order.store');
    Route::patch('kitchen/orders/{order}/status', [KitchenController::class, 'updateStatus'])->name('kitchen.order.status');
    // {item} is looked up through $order->items(), so a dish of another restaurant's order can't be moved.
    Route::patch('kitchen/orders/{order}/items/{item}/status', [KitchenController::class, 'updateDishStatus'])
        ->scopeBindings()->name('kitchen.dish.status');
    Route::delete('kitchen/orders/{order}', [KitchenController::class, 'destroy'])->name('kitchen.order.destroy');
    Route::post('kitchen/columns/reorder', [KitchenController::class, 'reorderColumns'])->name('kitchen.column.reorder');
    Route::post('kitchen/columns', [KitchenController::class, 'storeColumn'])->name('kitchen.column.store');
    Route::put('kitchen/columns/{column}', [KitchenController::class, 'updateColumn'])->name('kitchen.column.update');
    Route::delete('kitchen/columns/{column}', [KitchenController::class, 'destroyColumn'])->name('kitchen.column.destroy');
});

Route::middleware('permission:billing.view')->group(function () {
    Route::get('billing', [BillingController::class, 'index'])->name('billing.index');
});

Route::middleware('permission:menu.manage')->group(function () {
    Route::get('menu', [MenuController::class, 'index'])->name('menu.index');
    Route::post('menu', [MenuController::class, 'store'])->name('menu.store');
    Route::post('menu/reorder', [MenuController::class, 'reorder'])->name('menu.reorder'); // before menu/{menuItem}
    Route::get('menu/{menuItem}', [MenuController::class, 'show'])->name('menu.show');
    Route::post('menu/{menuItem}', [MenuController::class, 'update'])->name('menu.update');
    Route::patch('menu/{menuItem}/toggle', [MenuController::class, 'toggleAvailability'])->name('menu.toggle');
    Route::delete('menu/{menuItem}', [MenuController::class, 'destroy'])->name('menu.destroy');

    Route::get('menu-category', [MenuCategoryController::class, 'index'])->name('menu_category.index');
    Route::post('menu-category', [MenuCategoryController::class, 'store'])->name('menu_category.store');
    Route::put('menu-category/{menuCategory}', [MenuCategoryController::class, 'update'])->name('menu_category.update');
    Route::delete('menu-category/{menuCategory}', [MenuCategoryController::class, 'destroy'])->name('menu_category.destroy');
});

Route::middleware('permission:reports.view')->group(function () {
    Route::get('report', [ReportController::class, 'index'])->name('report.index');
});

Route::middleware('permission:users.manage')->group(function () {
    Route::get('user', [UserController::class, 'index'])->name('user.index');
    Route::post('user', [UserController::class, 'store'])->name('user.store');
    Route::put('user/{user}', [UserController::class, 'update'])->name('user.update');
    Route::patch('user/{user}/toggle', [UserController::class, 'toggleActive'])->name('user.toggle');
    Route::delete('user/{user}', [UserController::class, 'destroy'])->name('user.destroy');
    Route::post('roles', [RoleController::class, 'store'])->name('role.store');
    Route::put('roles/{role}', [RoleController::class, 'update'])->name('role.update');
    Route::delete('roles/{role}', [RoleController::class, 'destroy'])->name('role.destroy');
});

Route::middleware('permission:settings.manage')->prefix('settings')->name('settings.')->group(function () {
    Route::get('{section?}', [SettingController::class, 'index'])->name('index')
        ->where('section', 'general|theme|homepage|about|contact|social');
    Route::put('{section}', [SettingController::class, 'update'])->name('update')
        ->where('section', 'general|theme|homepage|about|contact');

    Route::get('navigation', [NavMenuItemController::class, 'index'])->name('navigation.index');
    Route::post('navigation', [NavMenuItemController::class, 'store'])->name('navigation.store');
    Route::put('navigation/{navMenuItem}', [NavMenuItemController::class, 'update'])->name('navigation.update');
    Route::delete('navigation/{navMenuItem}', [NavMenuItemController::class, 'destroy'])->name('navigation.destroy');
    Route::post('navigation/reorder', [NavMenuItemController::class, 'reorder'])->name('navigation.reorder');

    Route::get('mobile-app', [MobileAppController::class, 'index'])->name('mobile_app.index');
});

Route::middleware('permission:suppliers.manage')->group(function () {
    Route::get('suppliers', [SupplierController::class, 'index'])->name('supplier.index');
    Route::post('suppliers', [SupplierController::class, 'store'])->name('supplier.store');
    Route::put('suppliers/{supplier}', [SupplierController::class, 'update'])->name('supplier.update');
    Route::delete('suppliers/{supplier}', [SupplierController::class, 'destroy'])->name('supplier.destroy');
});

Route::middleware('permission:inventory.manage')->group(function () {
    Route::get('inventory', [InventoryController::class, 'index'])->name('inventory.index');

    Route::post('inventory-categories', [InventoryController::class, 'storeCategory'])->name('inventory_category.store');
    Route::put('inventory-categories/{inventoryCategory}', [InventoryController::class, 'updateCategory'])->name('inventory_category.update');
    Route::delete('inventory-categories/{inventoryCategory}', [InventoryController::class, 'destroyCategory'])->name('inventory_category.destroy');

    Route::post('inventory-items', [InventoryController::class, 'storeItem'])->name('inventory_item.store');
    Route::put('inventory-items/{inventoryItem}', [InventoryController::class, 'updateItem'])->name('inventory_item.update');
    Route::delete('inventory-items/{inventoryItem}', [InventoryController::class, 'destroyItem'])->name('inventory_item.destroy');
});

Route::middleware('permission:purchase_orders.manage')->group(function () {
    Route::get('purchase-orders', [PurchaseOrderController::class, 'index'])->name('purchase_order.index');
    Route::post('purchase-orders', [PurchaseOrderController::class, 'store'])->name('purchase_order.store');
    Route::put('purchase-orders/{purchaseOrder}', [PurchaseOrderController::class, 'update'])->name('purchase_order.update');
    Route::delete('purchase-orders/{purchaseOrder}', [PurchaseOrderController::class, 'destroy'])->name('purchase_order.destroy');
});


Route::middleware('permission:customers.manage')->group(function () {
    Route::get('customers', [CustomerController::class, 'index'])->name('customer.index');
    Route::put('customers/{customer}', [CustomerController::class, 'update'])->name('customer.update');
    Route::delete('customers/{customer}', [CustomerController::class, 'destroy'])->name('customer.destroy');
});


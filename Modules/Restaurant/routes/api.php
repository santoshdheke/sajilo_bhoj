<?php

use Illuminate\Support\Facades\Route;
use Modules\Restaurant\Http\Controllers\Api\MenuController;
use Modules\Restaurant\Http\Controllers\Api\OrderController;
use Modules\Restaurant\Http\Controllers\Api\StaffAuthController;
use Modules\Restaurant\Http\Controllers\Api\TableController;

/*
| Mobile app API, under /api/staff on restaurant domains.
| Send the token from login as "Authorization: Bearer <token>".
| Data is scoped to the logged-in staff member's branch; each group needs one of the role permissions listed.
*/

Route::prefix('staff')->name('staff.')->group(function () {
    Route::post('login', [StaffAuthController::class, 'login'])->middleware('throttle:10,1')->name('login');
    Route::post('forgot-password', [StaffAuthController::class, 'forgotPassword'])->middleware('throttle:5,1')->name('password.forgot');
    Route::post('reset-password', [StaffAuthController::class, 'resetPassword'])->middleware('throttle:10,1')->name('password.reset');

    Route::middleware('auth:staff_api')->group(function () {
        Route::get('me', [StaffAuthController::class, 'me'])->name('me');
        Route::post('logout', [StaffAuthController::class, 'logout'])->name('logout');
        Route::put('profile', [StaffAuthController::class, 'updateProfile'])->name('profile.update');
        Route::put('password', [StaffAuthController::class, 'changePassword'])->middleware('throttle:10,1')->name('password.update');

        Route::get('rooms', [TableController::class, 'rooms'])
            ->middleware('permission:tables.manage,orders.manage,kitchen.manage')->name('rooms');

        Route::get('menu', [MenuController::class, 'index'])
            ->middleware('permission:orders.manage,kitchen.manage,menu.manage')->name('menu');

        Route::middleware('permission:orders.manage,kitchen.manage')->group(function () {
            Route::get('order-statuses', [OrderController::class, 'statuses'])->name('orders.statuses');
            Route::get('orders', [OrderController::class, 'index'])->name('orders.index');
            Route::post('orders', [OrderController::class, 'store'])->name('orders.store');
            Route::get('orders/{id}', [OrderController::class, 'show'])->whereNumber('id')->name('orders.show');
            Route::put('orders/{id}', [OrderController::class, 'update'])->whereNumber('id')->name('orders.update');
            Route::post('orders/{id}/items/{itemId}/cancel', [OrderController::class, 'cancelItem'])
                ->whereNumber(['id', 'itemId'])->name('orders.items.cancel');
            Route::patch('orders/{id}/status', [OrderController::class, 'updateStatus'])->whereNumber('id')->name('orders.status');
        });
    });
});

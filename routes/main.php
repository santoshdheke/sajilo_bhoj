<?php

use App\Http\Controllers\Main\AuthController;
use App\Http\Controllers\Main\CompanyController;
use App\Http\Controllers\Main\DashboardController;
use Illuminate\Support\Facades\Route;

/*
| The SajiloBhoj control panel. Only served on the main domain (MAIN_DOMAIN in .env),
| loaded from routes/web.php with the "web" middleware, the domain and the "main." name prefix.
*/

Route::get('login', [AuthController::class, 'showLogin'])->name('login');
Route::post('login', [AuthController::class, 'login'])->middleware('throttle:5,1')->name('login.attempt');

Route::middleware('auth:main')->group(function () {
    Route::post('logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/', DashboardController::class)->name('dashboard');

    Route::get('companies', [CompanyController::class, 'index'])->name('companies.index');
    Route::get('companies/{company}', [CompanyController::class, 'show'])->name('companies.show');
    Route::patch('companies/{company}/status', [CompanyController::class, 'toggleStatus'])->name('companies.status');
});

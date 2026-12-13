<?php

use Illuminate\Support\Facades\Route;
use Modules\Restaurant\Http\Controllers\CompanyRegistrationController;

// Restaurant sign-up ("Create your workspace"). Linked from the 410 "no workspace here" page,
// so it must work on a host that has no company yet. The owner's email is verified by a 6-digit
// code on the form itself, before the restaurant is created (same flow as the shop sign-up).
Route::get('/restaurant/register', [CompanyRegistrationController::class, 'create'])->name('restaurant.register.create');
Route::post('/restaurant/register', [CompanyRegistrationController::class, 'store'])->middleware('throttle:10,1,restaurant-register')->name('restaurant.register.store');
Route::post('/restaurant/register/send-otp', [CompanyRegistrationController::class, 'sendOtp'])->middleware('throttle:5,1,restaurant-register-send')->name('restaurant.register.send_otp');
Route::post('/restaurant/register/verify-otp', [CompanyRegistrationController::class, 'verifyOtp'])->middleware('throttle:10,1,restaurant-register-verify')->name('restaurant.register.verify_otp');
Route::permanentRedirect('/get-started', '/restaurant/register')->name('restaurant.register.legacy');

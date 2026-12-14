<?php

use Illuminate\Support\Facades\Route;
use Modules\School\Http\Controllers\Auth\RegisterSchoolController;

// School sign-up. Linked from the 410 "no workspace here" page, so it must work on a host
// that has no company yet. The school's domain is the host being visited. The administrator's
// email is verified by a 6-digit code before the school is created.
Route::get('/school/register', [RegisterSchoolController::class, 'create'])->name('school.register.create');
Route::post('/school/register', [RegisterSchoolController::class, 'store'])->middleware('throttle:10,1,school-register')->name('school.register.store');
Route::post('/school/register/send-otp', [RegisterSchoolController::class, 'sendOtp'])->middleware('throttle:5,1,school-register-send')->name('school.register.send_otp');
Route::post('/school/register/verify-otp', [RegisterSchoolController::class, 'verifyOtp'])->middleware('throttle:10,1,school-register-verify')->name('school.register.verify_otp');

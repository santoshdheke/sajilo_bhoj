<?php

use App\Http\Controllers\DomainConotroller;
use App\Support\Workspace;
use Illuminate\Support\Facades\Route;

Route::get('company-type', [DomainConotroller::class, 'companyType']);
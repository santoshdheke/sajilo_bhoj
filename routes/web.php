<?php

use App\Support\Workspace;
use Illuminate\Support\Facades\Route;

// A host with no company yet: "/" shows the 410 "create your workspace" page (RequireWorkspace),
// linking to the modules' sign-up pages. Hosts with a company get "/" from their module instead.
if (Workspace::isUnclaimedHost()) {
    Route::get('/', fn () => abort(410, request()->getHost()))->name('workspace.missing');
}

// The main domain (MAIN_DOMAIN in .env) runs the SajiloBhoj control panel for every workspace.
if ($mainDomain = Workspace::mainDomain()) {
    Route::domain($mainDomain)->name('main.')->group(base_path('routes/main.php'));
}

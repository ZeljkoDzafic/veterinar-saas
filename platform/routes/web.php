<?php

use App\Http\Controllers\OrganizationSwitchController;
use Illuminate\Support\Facades\Route;

// Branded landing page; staff sign in at /practice.
Route::view('/', 'welcome')->name('home');

// Active organization selection: limited to the caller's own memberships (A-01).
Route::post('/organizations/switch', OrganizationSwitchController::class)
    ->middleware(['auth', 'tenant', 'throttle:30,1'])
    ->name('organizations.switch');

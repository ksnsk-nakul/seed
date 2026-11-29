<?php

use App\Http\Controllers\PasskeyEndpointsController;
use App\Http\Controllers\Settings\ApplicationController;
use App\Http\Controllers\Settings\ProfileController;
use App\Http\Controllers\Settings\SecurityController;
use App\Http\Controllers\Settings\SystemController;
use Illuminate\Auth\Middleware\RequirePassword;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth'])->group(function () {
    Route::redirect('settings', '/settings/profile');

    Route::get('settings/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('settings/profile', [ProfileController::class, 'update'])->name('profile.update');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::delete('settings/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::get('settings/security', [SecurityController::class, 'edit'])
        ->middleware(RequirePassword::class)
        ->name('security.edit');

    Route::put('settings/password', [SecurityController::class, 'update'])
        ->middleware('throttle:6,1')
        ->name('user-password.update');

    Route::inertia('settings/appearance', 'settings/appearance')->name('appearance.edit');
});

Route::middleware(['auth', 'verified', 'admin'])->group(function () {
    Route::get('settings/application', [ApplicationController::class, 'edit'])->name('application.edit');
    Route::post('settings/application', [ApplicationController::class, 'update'])->name('application.update');

    Route::get('settings/system', [SystemController::class, 'edit'])->name('system.edit');
    Route::post('settings/system/{action}', [SystemController::class, 'clear'])
        ->whereIn('action', ['cache', 'config', 'route', 'view', 'optimize', 'optimize-clear'])
        ->name('system.clear');
});

Route::get('.well-known/passkey-endpoints', PasskeyEndpointsController::class)
    ->name('well-known.passkeys');

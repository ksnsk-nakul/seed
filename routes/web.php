<?php

use App\Http\Controllers\Installer\InstallerController;
use App\Http\Middleware\EnsureNotInstalled;
use Illuminate\Support\Facades\Route;

Route::middleware(EnsureNotInstalled::class)
    ->prefix('install')
    ->name('install.')
    ->group(function () {
        Route::get('/', [InstallerController::class, 'show'])->name('show');
        Route::post('requirements', [InstallerController::class, 'requirements'])->name('requirements');
        Route::post('database', [InstallerController::class, 'database'])->name('database');
        Route::post('admin', [InstallerController::class, 'admin'])->name('admin');
        Route::post('application', [InstallerController::class, 'application'])->name('application');
        Route::post('services', [InstallerController::class, 'services'])->name('services');
        Route::post('finish', [InstallerController::class, 'finish'])->name('finish');
        Route::post('reset', [InstallerController::class, 'reset'])->name('reset');
    });

Route::inertia('/', 'welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::inertia('dashboard', 'dashboard')->name('dashboard');
});

require __DIR__.'/settings.php';

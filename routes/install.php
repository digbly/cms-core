<?php

use Digbly\Core\Installer\Http\Controllers\Web\InstallerController;
use Digbly\Core\Installer\Http\Middleware\EnsureNotInstalled;
use Illuminate\Support\Facades\Route;

$path = trim((string) config('installer.path', 'install'), '/');
$path = $path !== '' ? $path : 'install';

Route::middleware(EnsureNotInstalled::class)->group(function () use ($path) {
    Route::get($path, [InstallerController::class, 'show'])->name('install');
    Route::post($path, [InstallerController::class, 'store'])
        ->middleware('throttle:10,1')
        ->name('install.store');
});

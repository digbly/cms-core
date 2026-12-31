<?php

namespace Digbly\Core\Installer\Providers;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class InstallerServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $root = dirname(__DIR__, 3);

        $this->loadViewsFrom($root.'/resources/installer/views', 'installer');
        $this->loadTranslationsFrom($root.'/resources/installer/lang', 'installer');

        Route::middleware('web')->group(fn () => $this->loadRoutesFrom($root.'/routes/install.php'));
    }
}

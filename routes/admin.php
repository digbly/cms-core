<?php

use Digbly\Core\Admin\Enums\DashboardPermission;
use Digbly\Core\Admin\Enums\LanguagePermission;
use Digbly\Core\Admin\Enums\MediaPermission;
use Digbly\Core\Admin\Enums\MenuPermission;
use Digbly\Core\Admin\Enums\PagePermission;
use Digbly\Core\Admin\Enums\SettingPermission;
use Digbly\Core\Admin\Enums\ThemePermission;
use Digbly\Core\Admin\Enums\UserPermission;
use Digbly\Core\Admin\Enums\WidgetPermission;
use Digbly\Core\Admin\Http\Controllers\Admin\CustomizeController;
use Digbly\Core\Admin\Http\Controllers\Admin\DashboardController;
use Digbly\Core\Admin\Http\Controllers\Admin\LanguageController;
use Digbly\Core\Admin\Http\Controllers\Admin\LocaleController;
use Digbly\Core\Admin\Http\Controllers\Admin\MediaController;
use Digbly\Core\Admin\Http\Controllers\Admin\MenuController;
use Digbly\Core\Admin\Http\Controllers\Admin\PageController;
use Digbly\Core\Admin\Http\Controllers\Admin\SettingController;
use Digbly\Core\Admin\Http\Controllers\Admin\TranslationController;
use Digbly\Core\Admin\Http\Controllers\Admin\UserController;
use Digbly\Core\Admin\Http\Controllers\Admin\WidgetController;
use Digbly\Core\Admin\Http\Controllers\Web\SitemapController;
use Digbly\Core\Admin\Http\Middleware\RequireAdminPermission;
use Illuminate\Support\Facades\Route;

Route::get('sitemap.xml', [SitemapController::class, 'index'])
    ->name('sitemap.xml');

Route::get('sitemap/{page}.xml', [SitemapController::class, 'pages'])
    ->name('sitemap.pages')
    ->where('page', '[a-z0-9\-]+');

Route::get('sitemap/{provider}/page-{page}.xml', [SitemapController::class, 'provider'])
    ->name('sitemap.provider')
    ->where('provider', '[a-z0-9\-]+')
    ->where('page', '[0-9]+');

Route::middleware(['auth:web'])
    ->prefix(config('app.admin_prefix', 'admin'))
    ->group(function () {
        Route::get('/', [DashboardController::class, 'index'])
            ->middleware(RequireAdminPermission::class.':'.DashboardPermission::View->value)
            ->name('admin.dashboard');

        Route::post('locale', [LocaleController::class, 'update'])
            ->name('admin.locale.update');

        Route::middleware(RequireAdminPermission::class.':'.SettingPermission::Manage->value)
            ->prefix('settings')
            ->name('admin.settings.')
            ->group(function () {
                Route::get('general', [SettingController::class, 'general'])->name('general');
                Route::get('social', [SettingController::class, 'social'])->name('social');
                Route::put('/', [SettingController::class, 'store'])->name('update');
            });

        Route::middleware(RequireAdminPermission::class.':'.UserPermission::Manage->value)
            ->prefix('users')
            ->name('admin.users.')
            ->group(function () {
                Route::get('/', [UserController::class, 'index'])->name('index');
                Route::get('create', [UserController::class, 'create'])->name('create');
                Route::post('/', [UserController::class, 'store'])->name('store');
                Route::get('{user}/edit', [UserController::class, 'edit'])->name('edit');
                Route::put('{user}', [UserController::class, 'update'])->name('update');
                Route::delete('{user}', [UserController::class, 'destroy'])->name('destroy');
                Route::post('{user}/restore', [UserController::class, 'restore'])
                    ->withTrashed()
                    ->name('restore');
                Route::put('{user}/password', [UserController::class, 'resetPassword'])->name('password');
                Route::post('{user}/resend-verification', [UserController::class, 'resendVerification'])
                    ->name('resend-verification');
            });

        Route::prefix('languages')->name('admin.languages.')->group(function () {
            Route::get('/', [LanguageController::class, 'index'])
                ->middleware(RequireAdminPermission::class.':'.LanguagePermission::View->value)
                ->name('index');
            Route::post('/', [LanguageController::class, 'store'])
                ->middleware(RequireAdminPermission::class.':'.LanguagePermission::Create->value)
                ->name('store');
            Route::put('{language}', [LanguageController::class, 'update'])
                ->middleware(RequireAdminPermission::class.':'.LanguagePermission::Update->value)
                ->name('update');
            Route::put('{language}/default', [LanguageController::class, 'setDefault'])
                ->middleware(RequireAdminPermission::class.':'.LanguagePermission::Update->value)
                ->name('default');
            Route::delete('{language}', [LanguageController::class, 'destroy'])
                ->middleware(RequireAdminPermission::class.':'.LanguagePermission::Delete->value)
                ->name('destroy');
            Route::get('{language}/translations', [TranslationController::class, 'index'])
                ->middleware(RequireAdminPermission::class.':'.LanguagePermission::View->value)
                ->name('translations.index');
            Route::put('{language}/translations', [TranslationController::class, 'update'])
                ->middleware(RequireAdminPermission::class.':'.LanguagePermission::Update->value)
                ->name('translations.update');
        });

        Route::prefix('media')->name('admin.media.')->group(function () {
            Route::get('/', [MediaController::class, 'index'])
                ->middleware(RequireAdminPermission::class.':'.MediaPermission::MediaView->value)
                ->name('index');
            Route::get('list', [MediaController::class, 'list'])
                ->middleware(RequireAdminPermission::class.':'.MediaPermission::MediaView->value)
                ->name('list');
            Route::post('/', [MediaController::class, 'store'])
                ->middleware(RequireAdminPermission::class.':'.MediaPermission::MediaCreate->value)
                ->name('store');
            Route::post('chunk', [MediaController::class, 'storeChunk'])
                ->middleware(RequireAdminPermission::class.':'.MediaPermission::MediaCreate->value)
                ->name('chunk.store');
            Route::delete('chunk/{uploadId}', [MediaController::class, 'destroyChunk'])
                ->middleware(RequireAdminPermission::class.':'.MediaPermission::MediaCreate->value)
                ->whereUuid('uploadId')
                ->name('chunk.destroy');
            Route::delete('bulk', [MediaController::class, 'bulkDestroy'])
                ->middleware(RequireAdminPermission::class.':'.MediaPermission::MediaDelete->value)
                ->name('bulk-destroy');
            Route::put('{media}', [MediaController::class, 'update'])
                ->middleware(RequireAdminPermission::class.':'.MediaPermission::MediaUpdate->value)
                ->name('update');
            Route::delete('{media}', [MediaController::class, 'destroy'])
                ->middleware(RequireAdminPermission::class.':'.MediaPermission::MediaDelete->value)
                ->name('destroy');
        });

        Route::prefix('pages')->name('admin.pages.')->group(function () {
            Route::get('/', [PageController::class, 'index'])
                ->middleware(RequireAdminPermission::class.':'.PagePermission::View->value)
                ->name('index');
            Route::get('create', [PageController::class, 'create'])
                ->middleware(RequireAdminPermission::class.':'.PagePermission::Create->value)
                ->name('create');
            Route::post('/', [PageController::class, 'store'])
                ->middleware(RequireAdminPermission::class.':'.PagePermission::Create->value)
                ->name('store');
            Route::get('{page}/edit', [PageController::class, 'edit'])
                ->middleware(RequireAdminPermission::class.':'.PagePermission::Update->value)
                ->name('edit');
            Route::put('{page}', [PageController::class, 'update'])
                ->middleware(RequireAdminPermission::class.':'.PagePermission::Update->value)
                ->name('update');
            Route::delete('{page}', [PageController::class, 'destroy'])
                ->middleware(RequireAdminPermission::class.':'.PagePermission::Delete->value)
                ->name('destroy');
        });

        Route::prefix('menus')->name('admin.menus.')->group(function () {
            Route::get('/', [MenuController::class, 'index'])
                ->middleware(RequireAdminPermission::class.':'.MenuPermission::View->value)
                ->name('index');
            Route::post('/', [MenuController::class, 'store'])
                ->middleware(RequireAdminPermission::class.':'.MenuPermission::Create->value)
                ->name('store');
            Route::get('boxes/{box}/items', [MenuController::class, 'boxItems'])
                ->middleware(RequireAdminPermission::class.':'.MenuPermission::View->value)
                ->name('box-items');
            Route::put('{menu}', [MenuController::class, 'update'])
                ->middleware(RequireAdminPermission::class.':'.MenuPermission::Update->value)
                ->name('update');
            Route::delete('{menu}', [MenuController::class, 'destroy'])
                ->middleware(RequireAdminPermission::class.':'.MenuPermission::Delete->value)
                ->name('destroy');
        });

        Route::prefix('widgets')->name('admin.widgets.')->group(function () {
            Route::get('/', [WidgetController::class, 'index'])
                ->middleware(RequireAdminPermission::class.':'.WidgetPermission::View->value)
                ->name('index');
            Route::put('{sidebar}', [WidgetController::class, 'update'])
                ->middleware(RequireAdminPermission::class.':'.WidgetPermission::Update->value)
                ->name('update');
        });

        Route::prefix('customize')->name('admin.customize.')->group(function () {
            Route::get('/', [CustomizeController::class, 'index'])
                ->middleware(RequireAdminPermission::class.':'.ThemePermission::View->value)
                ->name('index');
            Route::post('/', [CustomizeController::class, 'update'])
                ->middleware(RequireAdminPermission::class.':'.ThemePermission::Update->value)
                ->name('update');
            Route::get('page-blocks/{page}', [CustomizeController::class, 'pageBlocks'])
                ->middleware(RequireAdminPermission::class.':'.ThemePermission::View->value)
                ->name('page-blocks');
        });
    });

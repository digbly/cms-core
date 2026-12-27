<?php

namespace Digbly\Core\Admin\Providers;

use Digbly\Core\Admin\Actions\Language\SetDefaultLanguage;
use Digbly\Core\Admin\Enums\DashboardPermission;
use Digbly\Core\Admin\Enums\LanguagePermission;
use Digbly\Core\Admin\Enums\MediaPermission;
use Digbly\Core\Admin\Enums\MenuPermission;
use Digbly\Core\Admin\Enums\PagePermission;
use Digbly\Core\Admin\Enums\SettingPermission;
use Digbly\Core\Admin\Enums\ThemePermission;
use Digbly\Core\Admin\Enums\UserPermission;
use Digbly\Core\Admin\Enums\WidgetPermission;
use Digbly\Core\Auth\Enums\SocialProvider;
use Digbly\Core\Facades\AdminTranslation;
use Digbly\Core\Facades\Menu;
use Digbly\Core\Facades\Setting;
use Digbly\Core\Facades\Sitemap;
use Digbly\Core\Models\Pages\PageTranslation;
use Digbly\Core\Support\MenuRepository;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class AdminServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $root = dirname(__DIR__, 3);

        $this->loadViewsFrom($root.'/resources/admin/views', 'admin');
        $this->loadTranslationsFrom($root.'/resources/admin/lang');

        Route::middleware('web')->group(fn () => $this->loadRoutesFrom($root.'/routes/admin.php'));

        $this->registerNavigation();
        $this->registerSettings();
        $this->registerAdminTranslations();
        $this->registerSitemaps();
        $this->registerLanguageSync();
    }

    /**
     * Keep the default language flag in step with the `language` setting when
     * it is changed from the settings page.
     */
    protected function registerLanguageSync(): void
    {
        add_action('settings.saved', function (array $data): void {
            if (is_string($data['language'] ?? null)) {
                app(SetDefaultLanguage::class)->markDefault($data['language']);
            }
        });
    }

    /**
     * Register the content sources that contribute URLs to the sitemap.
     */
    protected function registerSitemaps(): void
    {
        Sitemap::register('pages', PageTranslation::class);
    }

    /**
     * Register the admin translation directory owned by this feature.
     */
    protected function registerAdminTranslations(): void
    {
        AdminTranslation::make('admin', fn (): array => [
            'path' => dirname(__DIR__, 3).'/resources/admin/lang',
        ]);
    }

    /**
     * Register the admin SPA sidebar items owned by this feature.
     *
     * Feature modules register their own items; items are lazy callbacks so
     * labels are translated using the locale of the incoming request.
     */
    protected function registerNavigation(): void
    {
        $position = MenuRepository::POSITION_ADMIN;

        Menu::make('dashboard', fn () => [
            'label' => __('admin.nav.dashboard'),
            'to' => '/',
            'icon' => 'layout-dashboard',
            'permission' => DashboardPermission::View->value,
            'position' => $position,
            'priority' => 10,
        ]);

        Menu::make('media', fn () => [
            'label' => __('admin.nav.media'),
            'to' => '/media',
            'icon' => 'images',
            'permission' => MediaPermission::MediaView->value,
            'position' => $position,
            'priority' => 20,
        ]);

        Menu::make('users', fn () => [
            'label' => __('admin.nav.users'),
            'to' => '/users',
            'icon' => 'users',
            'permission' => UserPermission::Manage->value,
            'position' => $position,
            'priority' => 60,
        ]);

        Menu::make('settings', fn () => [
            'label' => __('admin.nav.settings'),
            'icon' => 'settings',
            'position' => $position,
            'priority' => 70,
        ]);

        Menu::make('settings.general', fn () => [
            'label' => __('admin.settings.general.title'),
            'to' => '/settings/general',
            'icon' => 'globe',
            'permission' => SettingPermission::Manage->value,
            'parent' => 'settings',
            'position' => $position,
            'priority' => 10,
        ]);

        Menu::make('settings.social', fn () => [
            'label' => __('admin.settings.social.title'),
            'to' => '/settings/social',
            'icon' => 'share-2',
            'permission' => SettingPermission::Manage->value,
            'parent' => 'settings',
            'position' => $position,
            'priority' => 20,
        ]);

        Menu::make('settings.languages', fn () => [
            'label' => __('admin.nav.languages'),
            'to' => '/languages',
            'icon' => 'languages',
            'permission' => LanguagePermission::View->value,
            'parent' => 'settings',
            'position' => $position,
            'priority' => 30,
        ]);

        Menu::make('appearance', fn () => [
            'label' => __('admin.nav.appearance'),
            'icon' => 'palette',
            'position' => $position,
            'priority' => 50,
        ]);

        Menu::make('menus', fn () => [
            'label' => __('admin.nav.menus'),
            'to' => '/menus',
            'icon' => 'menu',
            'permission' => MenuPermission::View->value,
            'parent' => 'appearance',
            'position' => $position,
            'priority' => 30,
        ]);

        Menu::make('widgets', fn () => [
            'label' => __('admin.nav.widgets'),
            'to' => '/widgets',
            'icon' => 'layout-grid',
            'permission' => WidgetPermission::View->value,
            'parent' => 'appearance',
            'position' => $position,
            'priority' => 20,
        ]);

        Menu::make('customize', fn () => [
            'label' => __('admin.nav.customize'),
            'to' => '/customize',
            'icon' => 'palette',
            'permission' => ThemePermission::View->value,
            'parent' => 'appearance',
            'position' => $position,
            'priority' => 99,
        ]);

        Menu::make('pages', fn () => [
            'label' => __('admin.nav.pages'),
            'to' => '/pages',
            'icon' => 'file-text',
            'permission' => PagePermission::View->value,
            'position' => $position,
            'priority' => 20,
        ]);
    }

    /**
     * Register the application setting definitions.
     */
    protected function registerSettings(): void
    {
        Setting::make('title')
            ->default((string) config('app.name'))
            ->type('string')
            ->translatable()
            ->rules(['nullable', 'string', 'max:255'])
            ->add();

        Setting::make('description')
            ->type('text')
            ->translatable()
            ->rules(['nullable', 'string', 'max:500'])
            ->add();

        Setting::make('sitename')
            ->type('string')
            ->rules(['nullable', 'string', 'max:120'])
            ->add();

        Setting::make('logo')
            ->type('media')
            ->rules(['nullable', 'string', 'uuid'])
            ->add();

        Setting::make('favicon')
            ->type('media')
            ->rules(['nullable', 'string', 'uuid'])
            ->add();

        Setting::make('banner')
            ->type('media')
            ->rules(['nullable', 'string', 'uuid'])
            ->add();

        Setting::make('user_registration')
            ->default(true)
            ->type('boolean')
            ->rules(['nullable', 'boolean'])
            ->add();

        Setting::make('user_verification')
            ->default(false)
            ->type('boolean')
            ->rules(['nullable', 'boolean'])
            ->add();

        Setting::make('multiple_language')
            ->default('none')
            ->type('select')
            ->rules(['nullable', 'string', 'in:none,session,prefix,subdomain'])
            ->add();

        Setting::make('language')
            ->default((string) config('translatable.fallback_locale', 'en'))
            ->type('string')
            ->rules(['nullable', 'string', 'max:10', 'exists:languages,code'])
            ->add();

        $this->registerSocialLoginSettings();
    }

    /**
     * Register the per-provider social login definitions. Credentials left
     * empty fall back to the values from the environment configuration.
     */
    protected function registerSocialLoginSettings(): void
    {
        foreach (SocialProvider::cases() as $provider) {
            Setting::make($provider->settingKey('enabled'))
                ->label($provider->label().' login')
                ->default($provider->hasEnvironmentCredentials())
                ->type('boolean')
                ->rules(['nullable', 'boolean'])
                ->disableShowApi()
                ->add();

            Setting::make($provider->settingKey('client_id'))
                ->type('string')
                ->rules(['nullable', 'string', 'max:255'])
                ->disableShowApi()
                ->add();

            Setting::make($provider->settingKey('client_secret'))
                ->type('string')
                ->rules(['nullable', 'string', 'max:255'])
                ->disableShowApi()
                ->add();
        }
    }
}

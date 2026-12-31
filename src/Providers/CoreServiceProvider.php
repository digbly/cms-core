<?php

namespace Digbly\Core\Providers;

use Digbly\Core\Admin\Enums\DashboardPermission;
use Digbly\Core\Admin\Enums\LanguagePermission;
use Digbly\Core\Admin\Enums\MediaPermission;
use Digbly\Core\Admin\Enums\MenuPermission;
use Digbly\Core\Admin\Enums\PagePermission;
use Digbly\Core\Admin\Enums\SettingPermission;
use Digbly\Core\Admin\Enums\ThemePermission;
use Digbly\Core\Admin\Enums\UserPermission;
use Digbly\Core\Admin\Enums\WidgetPermission;
use Digbly\Core\Admin\Http\Middleware\BlockAdminWritesInDemoMode;
use Digbly\Core\Admin\Http\Middleware\SetAdminLocale;
use Digbly\Core\Admin\Providers\AdminServiceProvider;
use Digbly\Core\Auth\Providers\AuthServiceProvider;
use Digbly\Core\Blog\Enums\Permission as BlogPermission;
use Digbly\Core\Blog\Providers\BlogServiceProvider;
use Digbly\Core\Console\Commands\CreateUserCommand;
use Digbly\Core\Console\Commands\GithubReleaseCommand;
use Digbly\Core\Console\Commands\PermissionGenerateCommand;
use Digbly\Core\Contracts\AdminTranslation as AdminTranslationContract;
use Digbly\Core\Contracts\Hook as HookContract;
use Digbly\Core\Contracts\Menu as MenuContract;
use Digbly\Core\Contracts\MenuBox as MenuBoxContract;
use Digbly\Core\Contracts\NavMenu as NavMenuContract;
use Digbly\Core\Contracts\PageBlock as PageBlockContract;
use Digbly\Core\Contracts\PageTemplate as PageTemplateContract;
use Digbly\Core\Contracts\Setting as SettingContract;
use Digbly\Core\Contracts\Sidebar as SidebarContract;
use Digbly\Core\Contracts\Sitemap as SitemapContract;
use Digbly\Core\Contracts\ThemeSetting as ThemeSettingContract;
use Digbly\Core\Contracts\Widget as WidgetContract;
use Digbly\Core\Facades\AdminTranslation;
use Digbly\Core\Http\Middleware\ShareAdminViewData;
use Digbly\Core\Installer\Http\Middleware\EnsureInstalled;
use Digbly\Core\Installer\Providers\InstallerServiceProvider;
use Digbly\Core\Support\AdminTranslationRepository;
use Digbly\Core\Support\Customizes\CustomizeRegistry;
use Digbly\Core\Support\HookRepository;
use Digbly\Core\Support\MenuBoxRepository;
use Digbly\Core\Support\MenuRepository;
use Digbly\Core\Support\NavMenuRepository;
use Digbly\Core\Support\PageBlockRepository;
use Digbly\Core\Support\PageTemplateRepository;
use Digbly\Core\Support\PermissionRegistry;
use Digbly\Core\Support\SettingRepository;
use Digbly\Core\Support\SidebarRepository;
use Digbly\Core\Support\SitemapRepository;
use Digbly\Core\Support\ThemeSettingRepository;
use Digbly\Core\Support\TranslationLoaders\DatabaseLoader;
use Digbly\Core\Support\WidgetRepository;
use Illuminate\Contracts\Foundation\CachesConfiguration;
use Illuminate\Contracts\Http\Kernel as HttpKernel;
use Illuminate\Contracts\View\Factory as ViewFactory;
use Illuminate\Session\Middleware\AuthenticateSession;
use Illuminate\Support\ServiceProvider;
use Illuminate\View\Compilers\BladeCompiler;
use Spatie\TranslationLoader\TranslationLoaders\Db;

class CoreServiceProvider extends ServiceProvider
{
    /**
     * Config files shipped with the core.
     *
     * @var list<string>
     */
    protected const CONFIGS = [
        'admin',
        'blog',
        'installer',
        'locales',
        'media-library',
        'modules',
        'permission',
        'translatable',
        'translation-loader',
    ];

    public function register(): void
    {
        $this->registerConfig();
        $this->useSafeTranslationLoader();
        $this->registerRegistries();

        $this->app->register(AdminServiceProvider::class);
        $this->app->register(AuthServiceProvider::class);
        $this->app->register(BlogServiceProvider::class);
        $this->app->register(InstallerServiceProvider::class);
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../../database/migrations');
        $this->registerPermissions();
        $this->registerSharedUi();
        $this->registerBladeDirectives();
        $this->registerMiddleware();

        if (! $this->app->runningInConsole()) {
            return;
        }

        $this->commands([
            CreateUserCommand::class,
            GithubReleaseCommand::class,
            PermissionGenerateCommand::class,
        ]);

        foreach (self::CONFIGS as $name) {
            $this->publishes(
                [$this->configFile($name) => $this->app->configPath($name.'.php')],
                'core-config'
            );
        }

        $this->publishes([__DIR__.'/../../public' => $this->app->publicPath('vendor/core')], 'core-assets');
    }

    /**
     * Apply the core config unless the application publishes its own file.
     *
     * mergeConfigFrom() is not enough here: third-party providers merge their
     * defaults first, and those defaults would win over the core values.
     */
    protected function registerConfig(): void
    {
        if ($this->app instanceof CachesConfiguration && $this->app->configurationIsCached()) {
            return;
        }

        $config = $this->app->make('config');

        foreach (self::CONFIGS as $name) {
            if (is_file($this->app->configPath($name.'.php'))) {
                continue;
            }

            $config->set($name, array_replace($config->get($name, []), require $this->configFile($name)));
        }
    }

    /**
     * Upgrade a published translation-loader config that still points at
     * Spatie's loader, which fails when the database is not available yet.
     */
    protected function useSafeTranslationLoader(): void
    {
        $config = $this->app->make('config');
        $loaders = $config->get('translation-loader.translation_loaders');

        if (! is_array($loaders)) {
            return;
        }

        $normalized = array_map(
            static fn (mixed $loader): mixed => $loader === Db::class ? DatabaseLoader::class : $loader,
            $loaders,
        );

        if ($normalized !== $loaders) {
            $config->set('translation-loader.translation_loaders', $normalized);
        }
    }

    /**
     * Register the UI shared by the built-in features. The application wins
     * over the core for any component or translation it also defines.
     */
    protected function registerSharedUi(): void
    {
        $shared = __DIR__.'/../../resources/shared';

        $this->loadViewsFrom($shared.'/views', 'core');

        // Searched after the application views, which makes `<x-ui.*>` overridable.
        $this->callAfterResolving('view', fn (ViewFactory $view) => $view->addLocation($shared.'/views'));

        // Later translation paths override earlier ones, so the application
        // path is appended again after the core ones.
        $this->loadTranslationsFrom($shared.'/lang');
        $this->loadTranslationsFrom($this->app->langPath());

        AdminTranslation::make('common', fn (): array => ['path' => $shared.'/lang']);
    }

    /**
     * `@do_action('name', $arg)` lets modules print markup into the views.
     */
    protected function registerBladeDirectives(): void
    {
        $this->callAfterResolving('blade.compiler', function (BladeCompiler $blade): void {
            $blade->directive('do_action', fn (string $expression): string => '<?php app(\\'.HookContract::class."::class)->doAction({$expression}); ?>");
        });
    }

    /**
     * The admin views need their shared data on every web request, and changing
     * a password only signs out other devices when the session is
     * authenticated. Appending through the kernel keeps both when it syncs its
     * groups again, and is a no-op for applications that already list them.
     */
    protected function registerMiddleware(): void
    {
        $this->callAfterResolving(HttpKernel::class, function (HttpKernel $kernel): void {
            // Keep the request redirect ahead of the web middleware group so
            // the installer works before session, cookie and database setup.
            $kernel->pushMiddleware(EnsureInstalled::class);
            $kernel->appendMiddlewareToGroup('web', AuthenticateSession::class);
            $kernel->appendMiddlewareToGroup('web', ShareAdminViewData::class);
            $kernel->appendMiddlewareToGroup('web', SetAdminLocale::class);
            $kernel->appendMiddlewareToGroup('web', BlockAdminWritesInDemoMode::class);
        });
    }

    protected function registerPermissions(): void
    {
        $this->app->make(PermissionRegistry::class)->register([
            ...MenuPermission::values(),
            ...DashboardPermission::values(),
            ...UserPermission::values(),
            ...SettingPermission::values(),
            ...BlogPermission::values(),
            ...MediaPermission::values(),
            ...LanguagePermission::values(),
            ...WidgetPermission::values(),
            ...PagePermission::values(),
            ...ThemePermission::values(),
        ]);
    }

    protected function registerRegistries(): void
    {
        $this->app->singleton(HookContract::class, HookRepository::class);
        $this->app->singleton(AdminTranslationContract::class, AdminTranslationRepository::class);
        $this->app->singleton(SettingContract::class, SettingRepository::class);
        $this->app->singleton(ThemeSettingContract::class, ThemeSettingRepository::class);
        $this->app->singleton(MenuContract::class, MenuRepository::class);
        $this->app->singleton(MenuBoxContract::class, MenuBoxRepository::class);
        $this->app->singleton(NavMenuContract::class, NavMenuRepository::class);
        $this->app->singleton(WidgetContract::class, WidgetRepository::class);
        $this->app->singleton(SidebarContract::class, SidebarRepository::class);
        $this->app->singleton(PageBlockContract::class, PageBlockRepository::class);
        $this->app->singleton(PageTemplateContract::class, PageTemplateRepository::class);
        $this->app->singleton(SitemapContract::class, SitemapRepository::class);
        $this->app->singleton(CustomizeRegistry::class);
        $this->app->singleton(PermissionRegistry::class);
    }

    protected function configFile(string $name): string
    {
        return __DIR__.'/../../config/'.$name.'.php';
    }
}

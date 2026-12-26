<?php

namespace Digbly\Core\Tests;

use Astrotomic\Translatable\TranslatableServiceProvider;
use Digbly\Core\Providers\CoreServiceProvider;
use Digbly\Core\Support\SettingsRegistry;
use Digbly\Core\Support\ThemeSettingsRegistry;
use Digbly\Core\Tests\Fixtures\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Passport\PassportServiceProvider;
use Laravel\Socialite\SocialiteServiceProvider;
use Orchestra\Testbench\TestCase as Testbench;
use Spatie\MediaLibrary\MediaLibraryServiceProvider;
use Spatie\Permission\PermissionServiceProvider;
use Spatie\Sitemap\SitemapServiceProvider;
use Spatie\TranslationLoader\TranslationServiceProvider;

abstract class TestCase extends Testbench
{
    use RefreshDatabase;

    /**
     * Keep the settings the built-in features register while booting.
     */
    protected bool $keepBuiltInSettings = false;

    protected function setUp(): void
    {
        SettingsRegistry::flush();
        ThemeSettingsRegistry::flush();

        parent::setUp();

        // Drop what the built-in features registered while booting, so every
        // test starts from empty setting registries.
        if (! $this->keepBuiltInSettings) {
            SettingsRegistry::flush();
            ThemeSettingsRegistry::flush();
        }

        $this->app['view']->addNamespace('fixtures', __DIR__.'/Fixtures/views');
    }

    protected function tearDown(): void
    {
        parent::tearDown();

        // The setting registries are static and would leak between tests.
        SettingsRegistry::flush();
        ThemeSettingsRegistry::flush();
    }

    protected function getPackageProviders($app): array
    {
        return [
            CoreServiceProvider::class,
            PassportServiceProvider::class,
            SocialiteServiceProvider::class,
            TranslatableServiceProvider::class,
            PermissionServiceProvider::class,
            MediaLibraryServiceProvider::class,
            SitemapServiceProvider::class,
            TranslationServiceProvider::class,
        ];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('auth.providers.users.model', User::class);
        $app['config']->set('translatable.locales', ['en', 'vi']);
    }
}

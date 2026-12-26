<?php

namespace Digbly\Core\Tests\Feature\Support;

use Digbly\Core\Contracts\AdminTranslation as AdminTranslationContract;
use Digbly\Core\Facades\AdminTranslation;
use Digbly\Core\Support\AdminTranslations;
use Digbly\Core\Tests\ModulesTestCase;
use Illuminate\Support\Facades\File;

class AdminTranslationsTest extends ModulesTestCase
{
    public function test_locales_merge_application_and_module_directories(): void
    {
        foreach (['app/en', 'app/vendor', 'module/fr', 'module/en'] as $directory) {
            File::makeDirectory($this->modulesPath.'/lang/'.$directory, recursive: true);
        }

        $this->app->useLangPath($this->modulesPath.'/lang/app');
        // Replace the repository holding the built-in language directories.
        $this->app->forgetInstance(AdminTranslationContract::class);
        AdminTranslation::clearResolvedInstance(AdminTranslationContract::class);
        app(AdminTranslationContract::class)->make('blog', fn () => ['path' => $this->modulesPath.'/lang/module']);
        app(AdminTranslationContract::class)->make('unknown', fn () => []);

        $translations = new AdminTranslations;

        $this->assertSame(['en', 'fr'], $translations->locales());
        $this->assertNull($translations->path('unknown'));
        $this->assertNull($translations->path('not_registered'));
    }
}

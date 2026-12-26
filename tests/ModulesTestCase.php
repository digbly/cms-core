<?php

namespace Digbly\Core\Tests;

use Digbly\Core\Modules\ModulesServiceProvider;
use Illuminate\Support\Facades\File;

/**
 * Boots the module loader against an empty, throwaway modules directory.
 */
abstract class ModulesTestCase extends TestCase
{
    protected string $modulesPath;

    protected function setUp(): void
    {
        $this->modulesPath = sys_get_temp_dir().'/digbly-core-modules-'.uniqid();

        parent::setUp();
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->modulesPath);

        parent::tearDown();
    }

    protected function getPackageProviders($app): array
    {
        return [...parent::getPackageProviders($app), ModulesServiceProvider::class];
    }

    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);

        $app['config']->set('modules.paths.modules', $this->modulesPath);
        $app['config']->set('modules.activator', 'testing');
    }
}

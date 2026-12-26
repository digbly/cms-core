<?php

namespace Digbly\Core\Tests\Feature\Console;

use Digbly\Core\Modules\FileRepository;
use Digbly\Core\Tests\ModulesTestCase;
use Illuminate\Support\Facades\Artisan;
use Nwidart\Modules\Contracts\RepositoryInterface;
use PHPUnit\Framework\Attributes\DataProvider;

class ModulesTest extends ModulesTestCase
{
    public function test_the_core_file_repository_is_bound(): void
    {
        $this->assertInstanceOf(FileRepository::class, app(RepositoryInterface::class));
    }

    public function test_unknown_modules_resolve_to_a_slugged_path(): void
    {
        $this->assertSame(
            $this->modulesPath.'/my-shop/',
            app(RepositoryInterface::class)->getModulePath('My Shop')
        );
    }

    #[DataProvider('generators')]
    public function test_generators_do_not_offer_inertia(string $command): void
    {
        $definition = Artisan::all()[$command]->getDefinition();

        $this->assertFalse($definition->hasOption('inertia'));
    }

    public static function generators(): array
    {
        return [['module:make'], ['module:make-controller'], ['module:make-middleware']];
    }
}

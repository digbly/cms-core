<?php

namespace Digbly\Core\Tests\Unit\Support;

use Digbly\Core\Support\AdminTranslationRepository;
use Digbly\Core\Support\MenuBoxRepository;
use Digbly\Core\Support\NavMenuRepository;
use Digbly\Core\Support\PageBlockRepository;
use Digbly\Core\Support\PageTemplateRepository;
use Digbly\Core\Support\PermissionRegistry;
use Digbly\Core\Support\SidebarRepository;
use Digbly\Core\Support\SitemapRepository;
use Digbly\Core\Support\WidgetRepository;
use Digbly\Core\Tests\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

class RegistriesTest extends TestCase
{
    #[DataProvider('entityRepositories')]
    public function test_entity_repositories_resolve_registered_keys(string $class): void
    {
        $repository = new $class;

        $this->assertNull($repository->get('missing'));
        $this->assertCount(0, $repository->all());

        $repository->make('main_area', fn () => ['label' => 'First']);
        $repository->make('main_area', fn () => ['label' => 'Second']);
        $repository->make('foot_area', fn () => []);

        $this->assertSame('Second', $repository->get('main_area')->label);
        $this->assertSame('Foot Area', $repository->get('foot_area')->label);
        $this->assertCount(2, $repository->all());
    }

    public static function entityRepositories(): array
    {
        return [
            'widget' => [WidgetRepository::class],
            'sidebar' => [SidebarRepository::class],
            'page block' => [PageBlockRepository::class],
            'page template' => [PageTemplateRepository::class],
        ];
    }

    public function test_definitions_are_evaluated_lazily(): void
    {
        $calls = 0;
        $repository = new WidgetRepository;
        $repository->make('lazy', function () use (&$calls) {
            $calls++;

            return [];
        });

        $this->assertSame(0, $calls);

        $repository->get('lazy');

        $this->assertSame(1, $calls);
    }

    #[DataProvider('arrayRepositories')]
    public function test_array_repositories_return_the_callback_result(string $class): void
    {
        $repository = new $class;

        $this->assertNull($repository->get('missing'));

        $repository->make('main', fn () => ['label' => 'Main']);

        $this->assertSame(['label' => 'Main'], $repository->get('main'));
        $this->assertSame(['main' => ['label' => 'Main']], collect($repository->all())->all());
    }

    public static function arrayRepositories(): array
    {
        return [
            'nav menu' => [NavMenuRepository::class],
            'admin translation' => [AdminTranslationRepository::class],
        ];
    }

    public function test_menu_boxes_are_sorted_by_priority(): void
    {
        $repository = new MenuBoxRepository;
        $repository->make('unprioritised', 'A', fn () => []);
        $repository->make('last', 'B', fn () => ['priority' => 200]);
        $repository->make('first', 'C', fn () => ['priority' => 1]);

        $this->assertSame(['first', 'unprioritised', 'last'], $repository->all()->keys()->all());
        $this->assertSame('C', $repository->get('first')['class']);
        $this->assertSame([], $repository->get('missing'));
    }

    public function test_permission_registry_accepts_strings_and_lists_without_duplicates(): void
    {
        $registry = new PermissionRegistry;

        $registry->register('users.view')->register(['users.view', 'users.edit'])->register([]);

        $this->assertSame(['users.view', 'users.edit'], $registry->all());
    }

    public function test_sitemap_repository_stores_provider_classes(): void
    {
        $repository = new SitemapRepository;
        $repository->register('pages', 'First');
        $repository->register('pages', 'Second');

        $this->assertSame('Second', $repository->get('pages'));
        $this->assertNull($repository->get('missing'));
        $this->assertSame(['pages' => 'Second'], $repository->all()->all());
    }
}

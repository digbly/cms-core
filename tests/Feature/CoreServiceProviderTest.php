<?php

namespace Digbly\Core\Tests\Feature;

use Digbly\Core\Contracts;
use Digbly\Core\Models\Permission;
use Digbly\Core\Support\Customizes\CustomizeRegistry;
use Digbly\Core\Support\PermissionRegistry;
use Digbly\Core\Tests\TestCase;
use Illuminate\Support\Facades\Schema;

class CoreServiceProviderTest extends TestCase
{
    public function test_registries_are_bound_as_singletons(): void
    {
        $abstracts = [
            Contracts\AdminTranslation::class, Contracts\Setting::class, Contracts\ThemeSetting::class,
            Contracts\Menu::class, Contracts\MenuBox::class, Contracts\NavMenu::class,
            Contracts\Widget::class, Contracts\Sidebar::class, Contracts\PageBlock::class,
            Contracts\PageTemplate::class, Contracts\Sitemap::class,
            CustomizeRegistry::class, PermissionRegistry::class,
        ];

        foreach ($abstracts as $abstract) {
            $this->assertSame($this->app->make($abstract), $this->app->make($abstract), $abstract);
        }
    }

    public function test_core_config_overrides_third_party_defaults(): void
    {
        $this->assertSame(Permission::class, config('permission.models.permission'));
        $this->assertSame('en', config('translatable.fallback_locale'));
    }

    public function test_core_migrations_are_loaded(): void
    {
        foreach (['settings', 'menus', 'pages', 'page_blocks', 'theme_sidebars', 'media_items', 'languages'] as $table) {
            $this->assertTrue(Schema::hasTable($table), $table);
        }

        $this->assertFalse(Schema::hasColumn('theme_settings', 'theme'));
    }
}

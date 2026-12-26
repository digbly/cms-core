<?php

namespace Digbly\Core\Tests\Feature\Models;

use Digbly\Core\Contracts\Setting;
use Digbly\Core\Contracts\ThemeSetting;
use Digbly\Core\Models\Language;
use Digbly\Core\Models\Menus\Menu;
use Digbly\Core\Models\Menus\MenuItem;
use Digbly\Core\Models\Pages\Page;
use Digbly\Core\Models\Pages\PageTranslation;
use Digbly\Core\Models\Permission;
use Digbly\Core\Models\Role;
use Digbly\Core\Tests\TestCase;

class ModelsTest extends TestCase
{
    public function test_language_codes_and_existence(): void
    {
        $this->assertEqualsCanonicalizing(['en', 'vi'], Language::codes());
        $this->assertSame(['vi'], Language::codesWithoutFallback());
        $this->assertTrue(Language::existsCode('vi'));
        $this->assertFalse(Language::existsCode('zz'));
    }

    public function test_default_language_resolution_order(): void
    {
        Language::query()->update(['is_default' => false]);
        $this->assertSame('en', Language::default());

        Language::query()->where('code', 'vi')->update(['is_default' => true]);
        $this->assertSame('vi', Language::default());

        app(Setting::class)->set('language', 'fr');
        $this->assertSame('fr', Language::default());
    }

    public function test_custom_menu_items_only_expose_safe_links(): void
    {
        $this->assertSame('/about', (new MenuItem(['link' => '/about']))->getUrl());
        $this->assertNull((new MenuItem(['link' => 'javascript:alert(1)']))->getUrl());
        $this->assertNull((new MenuItem(['link' => '   ']))->getUrl());
        $this->assertNull((new MenuItem)->getUrl());
    }

    public function test_menu_items_linked_to_models(): void
    {
        $missingClass = new MenuItem(['menuable_type' => 'App\\Nope', 'menuable_id' => '1']);
        $withoutUrl = new MenuItem(['menuable_type' => Page::class, 'menuable_id' => Page::create()->id]);

        $this->assertNull($missingClass->getUrl());
        $this->assertNull($withoutUrl->getUrl());
        $this->assertFalse($missingClass->is_custom);
        $this->assertSame('Page', $withoutUrl->menuable_class_name);
        $this->assertNull((new MenuItem)->menuable_class_name);
    }

    public function test_menu_loads_nested_items_in_order(): void
    {
        $menu = Menu::factory()->create();
        $create = fn (int $order, ?string $parent = null) => MenuItem::create([
            'menu_id' => $menu->id,
            'parent_id' => $parent,
            'box_key' => 'custom',
            'display_order' => $order,
        ]);

        $root = $create(1);
        $second = $create(2, $root->id);
        $first = $create(1, $root->id);
        $leaf = $create(1, $first->id);

        $items = Menu::query()->withDataItems()->find($menu->id)->items;

        $this->assertSame([$root->id], $items->modelKeys());
        $this->assertSame([$first->id, $second->id], $items[0]->children->modelKeys());
        $this->assertSame([$leaf->id], $items[0]->children[0]->children->modelKeys());
    }

    public function test_fill_translation_saves_one_row_per_locale(): void
    {
        $page = Page::create(['status' => 'published']);
        $page->fillTranslation('en', ['title' => 'About', 'slug' => 'about']);
        $page->fillTranslation('vi', ['title' => 'Giới thiệu', 'slug' => 'gioi-thieu', 'content' => 'x']);
        $page->fillTranslation('en', ['title' => 'About us', 'slug' => 'about']);

        $this->assertSame(2, PageTranslation::count());
        $this->assertSame('About us', $page->fresh()->translate('en')->title);
        $this->assertNull($page->fresh()->translate('en')->content);
    }

    public function test_home_page_comes_from_the_theme_setting(): void
    {
        $this->assertNull(Page::home());

        $page = Page::create(['status' => 'published']);
        app(ThemeSetting::class)->set('home_page', $page->id);

        $this->assertTrue(Page::home()->is($page));
    }

    public function test_sitemap_lists_published_pages_except_the_home_page(): void
    {
        foreach (['home' => 'published', 'about' => 'published', 'secret' => 'draft'] as $slug => $status) {
            $pages[$slug] = Page::create(['status' => $status]);
            $pages[$slug]->fillTranslation('en', ['title' => $slug, 'slug' => $slug]);
        }

        app(ThemeSetting::class)->set('home_page', $pages['home']->id);

        $translations = PageTranslation::query()->forSitemap()->get();

        $this->assertSame(['about'], $translations->pluck('slug')->all());
        $this->assertSame(url('about'), $translations[0]->getUrl());
        $this->assertSame(url('about'), $translations[0]->toSitemapTag()->url);
    }

    public function test_role_ignores_permissions_that_do_not_exist(): void
    {
        Permission::create(['name' => 'users.view']);
        $role = Role::create(['name' => 'editor']);

        $role->syncPermissions(['users.view', 'missing']);
        $role->revokePermissionTo('missing');

        $this->assertSame(['users.view'], $role->permissions()->pluck('name')->all());
    }
}

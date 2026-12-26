<?php

namespace Digbly\Core\Tests\Unit\Support;

use Digbly\Core\Support\MenuRepository;
use Digbly\Core\Tests\TestCase;

class MenuRepositoryTest extends TestCase
{
    public function test_get_returns_null_for_an_unknown_menu(): void
    {
        $this->assertNull((new MenuRepository)->get('missing'));
    }

    public function test_get_by_position_builds_urls_and_fills_defaults(): void
    {
        config(['app.admin_prefix' => 'admin']);

        $menus = new MenuRepository;
        $menus->make('dashboard', fn () => ['label' => 'Home']);
        $menus->make('users', fn () => ['label' => 'Users']);
        $menus->make('custom', fn () => ['url' => '/somewhere']);
        $menus->make('prefixed', fn () => ['url' => '/x', 'prefix' => 'api']);
        $menus->make('empty', fn () => []);
        $menus->make('other', fn () => ['position' => 'top']);

        $items = $menus->getByPosition('admin-left')->keyBy('key');

        $this->assertSame(['dashboard', 'users', 'custom', 'prefixed'], $items->keys()->all());
        $this->assertSame(url('admin'), $items['dashboard']['url']);
        $this->assertSame(url('admin/users'), $items['users']['url']);
        $this->assertSame(url('admin/somewhere'), $items['custom']['url']);
        $this->assertSame(url('api/x'), $items['prefixed']['url']);
        $this->assertSame('_self', $items['users']['target']);
        $this->assertSame(20, $items['users']['priority']);
    }

    public function test_tree_nests_and_sorts_items(): void
    {
        $menus = new MenuRepository;
        $menus->make('late', fn () => ['position' => 'admin', 'priority' => 50]);
        $menus->make('early', fn () => ['position' => 'admin', 'priority' => 1]);
        $menus->make('child', fn () => ['position' => 'admin', 'parent' => 'late']);
        $menus->make('orphan', fn () => ['position' => 'admin', 'parent' => 'missing', 'priority' => 99]);
        $menus->make('elsewhere', fn () => ['position' => 'top']);

        $tree = $menus->tree('admin');

        $this->assertSame(['early', 'late', 'orphan'], $tree->pluck('key')->all());
        $this->assertSame(['child'], $tree[1]['children']->pluck('key')->all());
        $this->assertSame('circle', $tree[0]['icon']);
        $this->assertSame('early', $tree[0]['label']);
    }
}

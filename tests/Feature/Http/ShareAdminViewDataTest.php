<?php

namespace Digbly\Core\Tests\Feature\Http;

use Digbly\Core\Contracts\Menu;
use Digbly\Core\Facades\Menu as MenuFacade;
use Digbly\Core\Http\Middleware\ShareAdminViewData;
use Digbly\Core\Tests\Fixtures\User;
use Digbly\Core\Tests\TestCase;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\View;

class ShareAdminViewDataTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Replace the repository holding the built-in sidebar items.
        $this->app->forgetInstance(Menu::class);
        MenuFacade::clearResolvedInstance(Menu::class);
        $menu = app(Menu::class);
        $menu->make('dashboard', fn () => ['position' => 'admin', 'to' => '/']);
        $menu->make('content', fn () => ['position' => 'admin']);
        $menu->make('posts', fn () => ['position' => 'admin', 'parent' => 'content', 'to' => '/posts', 'permission' => 'posts.view']);
        $menu->make('users', fn () => ['position' => 'admin', 'to' => '/users', 'permission' => 'users.view']);
    }

    public function test_guests_only_see_unprotected_links(): void
    {
        $this->share(null);

        $this->assertNull(value(View::shared('authUser')));
        $this->assertSame(['dashboard'], array_column(value(View::shared('adminMenu')), 'key'));
    }

    public function test_menu_is_filtered_by_permission_and_queried_once(): void
    {
        $user = $this->user(['posts.view']);
        $this->share($user);

        $menu = value(View::shared('adminMenu'));
        $authUser = value(View::shared('authUser'));

        $this->assertEqualsCanonicalizing(['dashboard', 'content'], array_column($menu, 'key'));
        $this->assertSame(['posts.view'], $authUser['permissions']);
        $this->assertFalse($authUser['is_super_admin']);
        $this->assertNull($authUser['avatar_url']);
        $this->assertSame(1, $user->lookups);
    }

    public function test_wildcard_permission_shows_everything(): void
    {
        $this->share($this->user(['*']));

        $this->assertEqualsCanonicalizing(
            ['dashboard', 'content', 'users'],
            array_column(value(View::shared('adminMenu')), 'key')
        );
    }

    public function test_flash_messages_prefix_and_locale_are_shared(): void
    {
        config(['app.admin_prefix' => 'backend']);
        $this->share(null, ['success' => 'Saved']);

        $this->assertSame(['success' => 'Saved', 'error' => null, 'warning' => null], View::shared('flash'));
        $this->assertSame('backend', View::shared('adminPrefix'));
        $this->assertSame('en', View::shared('locale'));
    }

    protected function share(?User $user, array $flash = []): void
    {
        $request = Request::create('/admin');
        $session = $this->app['session.store'];
        $session->put($flash);
        $request->setLaravelSession($session);
        $request->setUserResolver(fn () => $user);

        (new ShareAdminViewData)->handle($request, fn () => new Response);
    }

    protected function user(array $permissions): User
    {
        $user = new class extends User
        {
            public array $granted = [];

            public int $lookups = 0;

            public function permissionNames(): array
            {
                $this->lookups++;

                return $this->granted;
            }
        };
        $user->forceFill(['name' => 'A', 'email' => 'a@example.com']);
        $user->granted = $permissions;

        return $user;
    }
}

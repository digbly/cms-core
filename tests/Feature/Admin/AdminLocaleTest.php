<?php

namespace Digbly\Core\Tests\Feature\Admin;

use Digbly\Core\Admin\Http\Middleware\SetAdminLocale;
use Digbly\Core\Auth\Models\User;
use Digbly\Core\Tests\FeatureTestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;

class AdminLocaleTest extends FeatureTestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->artisan('permission:generate');
        $this->actingAs(User::factory()->create(['is_super_admin' => true]), 'web');
    }

    public function test_the_topbar_lists_the_site_languages(): void
    {
        $this->get('/admin')
            ->assertOk()
            ->assertSee(route('admin.locale.update'))
            ->assertSee('Vietnamese');
    }

    public function test_picking_a_language_is_remembered(): void
    {
        $this->from('/admin/languages')
            ->post('/admin/locale', ['locale' => 'vi'])
            ->assertRedirect('/admin/languages')
            ->assertCookie(SetAdminLocale::COOKIE, 'vi');
    }

    public function test_unknown_languages_are_rejected(): void
    {
        $this->post('/admin/locale', ['locale' => 'xx'])
            ->assertSessionHasErrors('locale')
            ->assertCookieMissing(SetAdminLocale::COOKIE);
    }

    public function test_only_the_interface_language_changes(): void
    {
        $this->withCookie(SetAdminLocale::COOKIE, 'vi')
            ->get('/admin')
            ->assertOk()
            ->assertSee('<html lang="vi">', false);

        $this->assertSame('en', app()->getLocale());
    }

    public function test_a_stale_cookie_is_ignored(): void
    {
        $this->withCookie(SetAdminLocale::COOKIE, 'xx')
            ->get('/admin')
            ->assertOk()
            ->assertSee('<html lang="en">', false);
    }
}

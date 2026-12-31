<?php

namespace Digbly\Core\Tests\Feature\Admin;

use Digbly\Core\Auth\Models\User;
use Digbly\Core\Blog\Models\Comment;
use Digbly\Core\Blog\Models\Post;
use Digbly\Core\Models\Pages\Page;
use Digbly\Core\Tests\FeatureTestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;

class DemoModeTest extends FeatureTestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->artisan('permission:generate');
        $this->admin = User::factory()->create(['is_super_admin' => true]);
    }

    public function test_demo_mode_is_disabled_by_default(): void
    {
        $this->assertEmpty(config('admin.demo_email'));

        $this->actingAs($this->admin, 'web')
            ->put('/admin/settings', ['sitename' => 'Normal mode'])
            ->assertRedirect();

        $this->assertSame('Normal mode', setting('sitename'));
    }

    public function test_demo_mode_blocks_admin_mutations(): void
    {
        config()->set('admin.demo_email', $this->admin->email);

        $comment = Comment::factory()->create();
        $pageCount = Page::count();
        $postCount = Post::count();

        $requests = [
            fn () => $this->put('/admin/settings', ['sitename' => 'Demo']),
            fn () => $this->post('/admin/users', []),
            fn () => $this->post('/admin/languages', ['code' => 'ja', 'name' => 'Japanese']),
            fn () => $this->post('/admin/media', []),
            fn () => $this->post('/admin/pages', []),
            fn () => $this->post('/admin/menus', ['name' => 'Demo']),
            fn () => $this->put('/admin/widgets/main', []),
            fn () => $this->post('/admin/customize', []),
            fn () => $this->post('/admin/blog/posts', []),
            fn () => $this->post('/admin/blog/categories', []),
            fn () => $this->put('/admin/blog/comments/'.$comment->id, ['status' => 'rejected']),
        ];

        $this->actingAs($this->admin, 'web');

        foreach ($requests as $send) {
            $send()->assertForbidden();
        }

        $this->assertSame($pageCount, Page::count());
        $this->assertSame($postCount, Post::count());
        $this->assertNotSame('Demo', setting('sitename'));
    }

    public function test_demo_email_restricts_only_the_matching_admin_account(): void
    {
        config()->set('admin.demo_email', 'demo@example.com');

        $demoAdmin = User::factory()->create([
            'email' => 'demo@example.com',
            'is_super_admin' => true,
        ]);
        $realAdmin = User::factory()->create([
            'email' => 'real@example.com',
            'is_super_admin' => true,
        ]);

        $this->actingAs($demoAdmin, 'web')
            ->get('/admin')
            ->assertOk();

        $this->actingAs($demoAdmin, 'web')
            ->put('/admin/settings', ['sitename' => 'Blocked'])
            ->assertForbidden();

        $this->actingAs($realAdmin, 'web')
            ->put('/admin/settings', ['sitename' => 'Real admin'])
            ->assertRedirect();

        $this->assertSame('Real admin', setting('sitename'));
        $this->assertNotSame('Blocked', setting('sitename'));
    }

    public function test_demo_mode_still_allows_viewing_and_switching_the_admin_locale(): void
    {
        config()->set('admin.demo_email', $this->admin->email);

        $this->actingAs($this->admin, 'web')
            ->get('/admin/settings/general')
            ->assertOk();

        $this->actingAs($this->admin, 'web')
            ->post('/admin/locale', ['locale' => 'en'])
            ->assertRedirect();

        $this->actingAs($this->admin, 'web')
            ->get('/admin/blog/posts')
            ->assertOk();
    }
}

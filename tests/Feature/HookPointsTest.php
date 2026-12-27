<?php

namespace Digbly\Core\Tests\Feature;

use Digbly\Core\Auth\Models\User;
use Digbly\Core\Models\Pages\Page;
use Digbly\Core\Tests\FeatureTestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use RuntimeException;

class HookPointsTest extends FeatureTestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->artisan('permission:generate');
    }

    protected function admin(): User
    {
        return User::factory()->create(['is_super_admin' => true]);
    }

    /**
     * @return array<string, string>
     */
    protected function pagePayload(): array
    {
        return ['title' => 'About', 'slug' => 'about', 'content' => '<p>Hello</p>'];
    }

    public function test_modules_can_add_rules_change_data_and_react_to_a_saved_page(): void
    {
        add_filter('page.rules', fn (array $rules): array => $rules + ['subtitle' => ['required', 'string']]);
        add_filter('page.data', fn (array $data): array => ['title' => 'Filtered'] + $data);

        $saved = [];
        add_action('page.created', function (Page $page, array $data) use (&$saved): void {
            $saved = $data;
        });

        $this->actingAs($this->admin(), 'web')
            ->post('/admin/pages', $this->pagePayload())
            ->assertSessionHasErrors('subtitle');

        $this->actingAs($this->admin(), 'web')
            ->post('/admin/pages', $this->pagePayload() + ['subtitle' => 'Team'])
            ->assertSessionHasNoErrors();

        $this->assertSame('Team', $saved['subtitle']);
        $this->assertDatabaseHas('page_translations', ['title' => 'Filtered']);
    }

    public function test_filtered_content_is_still_sanitized(): void
    {
        add_filter('page.data', fn (array $data): array => ['content' => '<p>Ok</p><script>x()</script>'] + $data);

        $this->actingAs($this->admin(), 'web')->post('/admin/pages', $this->pagePayload());

        $this->assertDatabaseMissing('page_translations', ['content' => '<p>Ok</p><script>x()</script>']);
        $this->assertDatabaseCount('page_translations', 1);
    }

    public function test_a_failing_action_rolls_the_page_back(): void
    {
        add_action('page.created', fn () => throw new RuntimeException('broken'));

        $this->actingAs($this->admin(), 'web')
            ->post('/admin/pages', $this->pagePayload())
            ->assertServerError();

        $this->assertDatabaseCount('pages', 0);
    }

    public function test_modules_can_print_into_views_and_change_the_admin_menu(): void
    {
        add_action('admin.head', function (): void {
            echo '<meta name="hooked-head">';
        });
        add_action('admin.pages.form', function (?array $page): void {
            echo '<input name="subtitle">';
        });
        add_filter('admin.menu', fn (Collection $menu): Collection => $menu->push([
            'key' => 'reports',
            'label' => 'Hooked reports',
            'to' => '/reports',
        ]));

        $this->actingAs($this->admin(), 'web')
            ->get('/admin/pages/create')
            ->assertOk()
            ->assertSee('<meta name="hooked-head">', false)
            ->assertSee('<input name="subtitle">', false)
            ->assertSee('Hooked reports');
    }

    public function test_public_registration_cannot_grant_super_admin(): void
    {
        add_filter('auth.register.data', fn (array $data): array => $data + ['is_super_admin' => true]);

        $this->post('/register', [
            'name' => 'Jane',
            'email' => 'jane@example.com',
            'password' => 'Secret123!',
            'password_confirmation' => 'Secret123!',
        ])->assertSessionHasNoErrors();

        $this->assertFalse(User::query()->where('email', 'jane@example.com')->firstOrFail()->isSuperAdmin());
    }
}

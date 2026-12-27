<?php

namespace Digbly\Core\Tests\Feature\Admin;

use Digbly\Core\Auth\Models\User;
use Digbly\Core\Contracts\Setting;
use Digbly\Core\Enums\PageStatus;
use Digbly\Core\Facades\PageTemplate;
use Digbly\Core\Models\Pages\Page;
use Digbly\Core\Tests\FeatureTestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Pagination\LengthAwarePaginator;

class PagePageTest extends FeatureTestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->artisan('permission:generate');
        app(Setting::class)->set('multiple_language', 'prefix');
    }

    protected function admin(): User
    {
        return User::factory()->create(['is_super_admin' => true]);
    }

    protected function base(): string
    {
        return '/admin/pages';
    }

    public function test_super_admin_can_view_pages(): void
    {
        $this->actingAs($this->admin(), 'web')
            ->get($this->base())
            ->assertOk()
            ->assertViewIs('admin::pages.index')
            ->assertViewHas('pages', fn (LengthAwarePaginator $pages): bool => $pages->total() === 0)
            ->assertViewHas('abilities', fn ($abilities): bool => is_array($abilities)
                && $abilities['create'] === true
                && $abilities['update'] === true
                && $abilities['delete'] === true)
            ->assertViewHas('filters', fn ($filters): bool => is_array($filters)
                && array_key_exists('search', $filters)
                && array_key_exists('status', $filters))
            ->assertSee(__('admin.pages.title'))
            ->assertSee(trans_or('admin.pages.addPage', 'Add page'))
            ->assertSee(route('admin.pages.create'), false);
    }

    public function test_super_admin_can_view_create_page_form(): void
    {
        $this->actingAs($this->admin(), 'web')
            ->get($this->base().'/create')
            ->assertOk()
            ->assertViewIs('admin::pages.form')
            ->assertSee(route('admin.pages.store'), false);
    }

    public function test_create_page_form_lists_registered_templates(): void
    {
        PageTemplate::make('landing', fn () => ['label' => 'Landing', 'blocks' => ['content' => 'Content']]);

        $this->actingAs($this->admin(), 'web')
            ->get($this->base().'/create')
            ->assertOk()
            ->assertViewHas('templates', fn (array $templates): bool => $templates === [
                ['key' => 'landing', 'label' => 'Landing'],
            ])
            ->assertSee('<option value="landing"', false)
            ->assertSee('Landing');
    }

    public function test_super_admin_can_view_edit_page_form(): void
    {
        $page = Page::create(['status' => PageStatus::Draft->value]);
        $page->fillTranslation('en', ['title' => 'Original', 'slug' => 'original', 'content' => '<p>old</p>', 'description' => 'Desc']);

        $this->actingAs($this->admin(), 'web')
            ->get($this->base().'/'.$page->id.'/edit')
            ->assertOk()
            ->assertViewIs('admin::pages.form')
            ->assertSee('Original')
            ->assertSee('original')
            ->assertSee(route('admin.pages.update', ['page' => $page->id]), false);
    }

    public function test_failed_page_update_redirects_back_with_old_input(): void
    {
        $admin = $this->admin();
        $page = Page::create(['status' => PageStatus::Draft->value]);
        $page->fillTranslation('en', ['title' => 'Original', 'slug' => 'original', 'content' => '<p>old</p>', 'description' => null]);

        $this->actingAs($admin, 'web')
            ->from($this->base().'/'.$page->id.'/edit')
            ->put($this->base().'/'.$page->id, [
                'translations' => ['en' => [
                    'title' => 'Edited Title',
                    'slug' => 'edited-title',
                    'content' => '<p>edited body</p>',
                    'description' => str_repeat('a', 501),
                ]],
                'status' => 'draft',
                'template' => 'landing',
            ])
            ->assertRedirect($this->base().'/'.$page->id.'/edit')
            ->assertSessionHasErrors('translations.en.description');

        $this->assertSame('Original', $page->fresh()->translate('en')->title);
    }

    public function test_super_admin_can_create_page(): void
    {
        $this->actingAs($this->admin(), 'web')
            ->post($this->base(), [
                'translations' => ['en' => [
                    'title' => 'About us',
                    'slug' => 'about-us',
                    'content' => '<p>Hello</p>',
                ]],
                'status' => PageStatus::Published->value,
            ])
            ->assertRedirect();

        $this->assertDatabaseCount('pages', 1);
        $this->assertDatabaseHas('page_translations', ['slug' => 'about-us', 'title' => 'About us']);
    }

    public function test_store_validates_required_title(): void
    {
        $this->actingAs($this->admin(), 'web')
            ->post($this->base(), ['translations' => ['en' => ['slug' => 'no-title']]])
            ->assertSessionHasErrors('translations.en.title');
    }

    public function test_page_content_is_sanitized_on_store_and_update(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin, 'web')
            ->post($this->base(), [
                'translations' => ['en' => [
                    'title' => 'Unsafe page',
                    'slug' => 'unsafe-page',
                    'content' => '<p onclick="evil()">Safe text</p><script>alert(1)</script>',
                ]],
                'status' => PageStatus::Published->value,
            ])
            ->assertRedirect();

        $page = Page::query()->firstOrFail();
        $stored = $page->fresh()->translate('en')->content;

        $this->assertStringNotContainsString('<script', $stored);
        $this->assertStringNotContainsString('onclick', $stored);
        $this->assertStringContainsString('Safe text', $stored);

        $this->actingAs($admin, 'web')
            ->put($this->base().'/'.$page->id, [
                'translations' => ['en' => [
                    'title' => 'Unsafe page',
                    'slug' => 'unsafe-page',
                    'content' => '<p>Updated</p><img src="javascript:alert(1)"><a href="javascript:alert(1)">Link</a>',
                ]],
                'status' => PageStatus::Published->value,
            ])
            ->assertRedirect();

        $updated = $page->fresh()->translate('en')->content;

        $this->assertStringNotContainsString('javascript:', $updated);
        $this->assertStringContainsString('Updated', $updated);
        $this->assertStringContainsString('Link', $updated);
    }

    public function test_page_editor_receives_sanitized_legacy_content(): void
    {
        $page = Page::create(['status' => PageStatus::Draft->value]);
        $page->fillTranslation('en', [
            'title' => 'Legacy page',
            'slug' => 'legacy-page',
            'content' => '<p onclick="evil()">Legacy body</p><script>alert(1)</script>',
            'description' => null,
        ]);

        $this->actingAs($this->admin(), 'web')
            ->get($this->base())
            ->assertOk()
            ->assertViewHas('pages', function (LengthAwarePaginator $pages): bool {
                $content = $pages->items()[0]['content'] ?? '';

                return str_contains($content, 'Legacy body')
                    && ! str_contains($content, '<script')
                    && ! str_contains($content, 'onclick');
            })
            ->assertDontSee('alert(1)', false)
            ->assertDontSee('onclick', false);
    }

    public function test_super_admin_can_update_page(): void
    {
        $page = Page::create(['status' => PageStatus::Draft->value]);
        $page->fillTranslation('en', ['title' => 'Old', 'slug' => 'old', 'content' => null, 'description' => null]);

        $this->actingAs($this->admin(), 'web')
            ->put($this->base().'/'.$page->id, [
                'translations' => ['en' => [
                    'title' => 'New Title',
                    'slug' => 'new-title',
                ]],
                'status' => PageStatus::Published->value,
            ])
            ->assertRedirect();

        $this->assertSame('New Title', $page->fresh()->translate('en')->title);
        $this->assertSame(PageStatus::Published, $page->fresh()->status);
    }

    public function test_translations_are_saved_per_language_and_removed_when_blank(): void
    {
        $admin = $this->admin();
        $blank = ['title' => '', 'slug' => '', 'content' => '', 'description' => ''];
        $english = ['title' => 'About', 'slug' => 'about'];

        $this->actingAs($admin, 'web')
            ->post($this->base(), ['translations' => [
                'en' => $english,
                'vi' => ['title' => 'Giới thiệu', 'slug' => 'gioi-thieu'],
            ]])
            ->assertSessionHasNoErrors();

        $page = Page::query()->firstOrFail();
        $this->assertDatabaseCount('page_translations', 2);

        $this->actingAs($admin, 'web')
            ->get($this->base().'/'.$page->id.'/edit')
            ->assertSee('translations[vi][title]', false)
            ->assertSee('gioi-thieu');

        $this->actingAs($admin, 'web')
            ->put($this->base().'/'.$page->id, ['translations' => ['en' => $english, 'vi' => $blank]])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseCount('page_translations', 1);
    }

    public function test_translations_require_the_default_language_and_complete_entries(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin, 'web')
            ->post($this->base(), ['translations' => ['vi' => ['title' => 'Giới thiệu', 'slug' => 'gioi-thieu']]])
            ->assertSessionHasErrors('translations.en.title');

        $this->actingAs($admin, 'web')
            ->post($this->base(), ['translations' => [
                'en' => ['title' => 'About', 'slug' => 'about'],
                'vi' => ['content' => '<p>Nội dung</p>'],
            ]])
            ->assertSessionHasErrors('translations.vi.title');

        $this->actingAs($admin, 'web')
            ->post($this->base(), ['translations' => [
                'en' => ['title' => 'About', 'slug' => 'about'],
                'vi' => ['title' => 'Giới thiệu', 'slug' => 'about'],
            ]])
            ->assertSessionHasErrors('translations.vi.slug');

        $this->assertDatabaseCount('pages', 0);
    }

    public function test_super_admin_can_delete_page(): void
    {
        $page = Page::create(['status' => PageStatus::Draft->value]);
        $page->fillTranslation('en', ['title' => 'Temp', 'slug' => 'temp', 'content' => null, 'description' => null]);

        $this->actingAs($this->admin(), 'web')
            ->delete($this->base().'/'.$page->id)
            ->assertRedirect();

        $this->assertDatabaseMissing('pages', ['id' => $page->id]);
    }

    public function test_user_without_permission_is_forbidden(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user, 'web')
            ->get($this->base())
            ->assertForbidden();
    }

    public function test_index_filters_pages_by_search_and_status(): void
    {
        $published = Page::create(['status' => PageStatus::Published->value]);
        $published->fillTranslation('en', ['title' => 'About us', 'slug' => 'about', 'content' => null, 'description' => null]);

        $draft = Page::create(['status' => PageStatus::Draft->value]);
        $draft->fillTranslation('en', ['title' => 'Contact', 'slug' => 'contact', 'content' => null, 'description' => null]);

        $admin = $this->admin();

        $this->actingAs($admin, 'web')
            ->get($this->base().'?search=about')
            ->assertOk()
            ->assertViewIs('admin::pages.index')
            ->assertViewHas('pages', fn (LengthAwarePaginator $pages): bool => count($pages->items()) === 1
                && $pages->items()[0]['title'] === 'About us'
                && $pages->items()[0]['slug'] === 'about')
            ->assertSee('About us')
            ->assertDontSee('Contact');

        $this->actingAs($admin, 'web')
            ->get($this->base().'?status=draft')
            ->assertOk()
            ->assertViewIs('admin::pages.index')
            ->assertViewHas('pages', fn (LengthAwarePaginator $pages): bool => count($pages->items()) === 1
                && $pages->items()[0]['slug'] === 'contact')
            ->assertSee('Contact')
            ->assertDontSee('About us');
    }
}

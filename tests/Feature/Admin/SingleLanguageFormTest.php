<?php

namespace Digbly\Core\Tests\Feature\Admin;

use Digbly\Core\Auth\Models\User;
use Digbly\Core\Contracts\Setting;
use Digbly\Core\Models\Language;
use Digbly\Core\Models\Pages\Page;
use Digbly\Core\Tests\FeatureTestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;

class SingleLanguageFormTest extends FeatureTestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->artisan('permission:generate');
        $this->actingAs(User::factory()->create(['is_super_admin' => true]), 'web');
    }

    public function test_only_the_default_language_is_editable_in_single_language_mode(): void
    {
        app(Setting::class)->set('multiple_language', 'none');

        $this->assertSame([Language::default()], Language::formLocales());
        $this->get('/admin/pages/create')
            ->assertOk()
            ->assertSee('data-locale-panel="en"', false)
            ->assertDontSee('data-locale-panel="vi"', false);
    }

    public function test_every_language_is_editable_in_multiple_language_mode(): void
    {
        app(Setting::class)->set('multiple_language', 'prefix');

        $this->get('/admin/pages/create')
            ->assertOk()
            ->assertSee('data-locale-panel="en"', false)
            ->assertSee('data-locale-panel="vi"', false);
    }

    public function test_hidden_translations_survive_saving_in_single_language_mode(): void
    {
        app(Setting::class)->set('multiple_language', 'prefix');

        $this->post('/admin/pages', ['translations' => [
            'en' => ['title' => 'About', 'slug' => 'about'],
            'vi' => ['title' => 'Gioi thieu', 'slug' => 'gioi-thieu'],
        ]])->assertSessionHasNoErrors();

        $page = Page::query()->firstOrFail();

        app(Setting::class)->set('multiple_language', 'none');

        $this->put("/admin/pages/{$page->id}", ['translations' => [
            'en' => ['title' => 'About us', 'slug' => 'about'],
        ]])->assertSessionHasNoErrors();

        $this->assertSame(
            ['en' => 'About us', 'vi' => 'Gioi thieu'],
            $page->translations()->pluck('title', 'locale')->sortKeys()->all()
        );
    }
}

<?php

namespace Digbly\Core\Tests\Feature\Admin;

use Digbly\Core\Auth\Models\User;
use Digbly\Core\Blog\Models\Post;
use Digbly\Core\Models\Language;
use Digbly\Core\Models\LanguageLine;
use Digbly\Core\Tests\FeatureTestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;

class LanguagePageTest extends FeatureTestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->artisan('permission:generate');
        $this->admin = User::factory()->create(['is_super_admin' => true]);
        $this->actingAs($this->admin, 'web');
    }

    public function test_pages_render_and_require_permission(): void
    {
        $this->get('/admin/languages')->assertOk()->assertSee('Vietnamese');
        $this->get('/admin/languages/'.$this->language('vi')->id.'/translations?group=admin')->assertOk();

        $this->actingAs(User::factory()->create(), 'web')->get('/admin/languages')->assertForbidden();
    }

    public function test_a_language_can_be_added_and_renamed(): void
    {
        $this->post('/admin/languages', ['code' => 'ja', 'name' => 'Japanese'])->assertSessionHasNoErrors();
        $this->put('/admin/languages/'.$this->language('ja')->id, ['name' => 'Nihongo', 'code' => 'ko']);

        $this->assertDatabaseHas('languages', ['code' => 'ja', 'name' => 'Nihongo']);
        $this->assertSame(['en', 'vi', 'ja'], Language::tabCodes());
    }

    public function test_unknown_or_duplicate_codes_are_rejected(): void
    {
        $this->post('/admin/languages', ['code' => 'xx-bad', 'name' => 'Bad'])->assertSessionHasErrors('code');
        $this->post('/admin/languages', ['code' => 'vi', 'name' => 'Again'])->assertSessionHasErrors('code');
    }

    public function test_the_default_language_stays_in_step_with_the_setting(): void
    {
        $this->put('/admin/languages/'.$this->language('vi')->id.'/default');

        $this->assertSame('vi', setting('language'));
        $this->assertTrue($this->language('vi')->is_default);
        $this->assertFalse($this->language('en')->is_default);

        $this->put('/admin/settings', ['language' => 'en'])->assertSessionHasNoErrors();

        $this->assertTrue($this->language('en')->is_default);
        $this->assertFalse($this->language('vi')->is_default);
    }

    public function test_the_default_and_fallback_languages_cannot_be_deleted(): void
    {
        $this->put('/admin/languages/'.$this->language('vi')->id.'/default');

        $this->delete('/admin/languages/'.$this->language('vi')->id)->assertSessionHasErrors('language');
        $this->delete('/admin/languages/'.$this->language('en')->id)->assertSessionHasErrors('language');
    }

    public function test_translations_of_a_deleted_language_survive_a_post_update(): void
    {
        $post = Post::create(['status' => 'draft']);
        $post->translations()->create(['locale' => 'vi', 'title' => 'Xin chao', 'slug' => 'xin-chao']);

        $this->delete('/admin/languages/'.$this->language('vi')->id)->assertSessionHasNoErrors();
        $this->put('/admin/blog/posts/'.$post->id, [
            'status' => 'draft',
            'translations' => [['locale' => 'en', 'title' => 'Hello', 'slug' => 'hello']],
        ])->assertSessionHasNoErrors();

        $this->assertEqualsCanonicalizing(['en', 'vi'], $post->translations()->pluck('locale')->all());
    }

    public function test_overrides_apply_to_one_locale_and_can_be_removed(): void
    {
        $url = '/admin/languages/'.$this->language('en')->id.'/translations';
        $original = trans('admin.nav.users', [], 'vi');

        $this->put($url, [
            'group' => 'admin',
            'lines' => [['key' => 'nav.users', 'value' => 'Members'], ['key' => 'nav.unknown', 'value' => 'No']],
        ])->assertSessionHasNoErrors();
        $this->app['translator']->setLoaded([]);

        $this->assertSame('Members', trans('admin.nav.users', [], 'en'));
        $this->assertSame($original, trans('admin.nav.users', [], 'vi'));
        $this->assertSame(1, LanguageLine::query()->count());

        $this->put($url, ['group' => 'admin', 'lines' => [['key' => 'nav.users', 'value' => '']]]);
        $this->app['translator']->setLoaded([]);

        $this->assertSame('Users', trans('admin.nav.users', [], 'en'));
        $this->assertSame(0, LanguageLine::query()->count());
    }

    private function language(string $code): Language
    {
        return Language::query()->where('code', $code)->firstOrFail();
    }
}

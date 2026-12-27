<?php

namespace Digbly\Core\Tests\Feature\Admin;

use Digbly\Core\Admin\Support\CustomizeCatalog;
use Digbly\Core\Auth\Models\User;
use Digbly\Core\Contracts\PageBlock as PageBlockContract;
use Digbly\Core\Contracts\Setting;
use Digbly\Core\Facades\PageBlock;
use Digbly\Core\Facades\Sidebar;
use Digbly\Core\Facades\Widget;
use Digbly\Core\Models\Language;
use Digbly\Core\Models\Pages\Page;
use Digbly\Core\Models\ThemeSidebar;
use Digbly\Core\Support\Entities\PageBlock as PageBlockDefinition;
use Digbly\Core\Support\PageBlockRenderer;
use Digbly\Core\Tests\FeatureTestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;

class LocalizedBuilderContentTest extends FeatureTestCase
{
    use RefreshDatabase;

    private Page $page;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->artisan('permission:generate');

        Language::query()->firstOrCreate(['code' => 'en'], ['name' => 'English']);
        Language::query()->firstOrCreate(['code' => 'vi'], ['name' => 'Vietnamese']);
        app(Setting::class)->set('language', 'en');
        app(Setting::class)->set('multiple_language', 'session');

        Sidebar::make('sidebar', fn () => ['label' => 'Main sidebar']);
        Widget::make('recent-posts', fn () => ['label' => 'Recent posts']);
        PageBlock::make('hero', fn () => ['label' => 'Hero', 'component' => 'Hero']);

        $this->page = Page::create(['status' => 'published']);
    }

    public function test_block_text_is_stored_and_resolved_per_language(): void
    {
        $this->saveBlocks([
            'block' => 'hero',
            'label' => 'Hero',
            'data' => ['title' => 'Welcome', 'description' => 'Intro', 'limit' => 3],
            'translations' => ['vi' => ['fields' => ['title' => 'Xin chào', 'description' => null, 'limit' => 9]]],
        ]);

        $this->assertSame(
            ['title' => 'Welcome', 'description' => 'Intro', 'limit' => 3],
            $this->resolvedData('en')
        );
        $this->assertSame(
            ['title' => 'Xin chào', 'description' => 'Intro', 'limit' => 3],
            $this->resolvedData('vi')
        );

        $block = app(CustomizeCatalog::class)->pageBlocksPayload($this->page->id)['content'][0];

        $this->assertSame('Welcome', $block['data']['title']);
        $this->assertSame(['title' => 'Xin chào'], $block['translations']['vi']['fields']);
    }

    public function test_a_non_default_locale_submission_keeps_the_default_text(): void
    {
        $this->saveBlocks(['block' => 'hero', 'data' => ['title' => 'Welcome'], 'translations' => []]);
        $id = $this->page->blocks()->value('id');

        $this->saveBlocks(['id' => $id, 'block' => 'hero', 'data' => ['title' => 'Xin chào', 'limit' => 2]], 'vi');

        $this->assertEquals(['title' => 'Welcome', 'limit' => 2], $this->resolvedData('en'));
        $this->assertEquals(['title' => 'Xin chào', 'limit' => 2], $this->resolvedData('vi'));
    }

    public function test_hidden_translations_survive_a_single_language_save(): void
    {
        $this->saveBlocks([
            'block' => 'hero',
            'data' => ['title' => 'Welcome'],
            'translations' => ['vi' => ['fields' => ['title' => 'Xin chào']], 'xx' => ['label' => 'Unknown']],
        ]);
        $id = $this->page->blocks()->value('id');
        app(Setting::class)->set('multiple_language', 'none');

        $this->saveBlocks(['id' => $id, 'block' => 'hero', 'data' => ['title' => 'Hello'], 'translations' => []]);

        $this->assertSame('Xin chào', $this->resolvedData('vi')['title']);
        $this->assertDatabaseMissing('page_block_translations', ['locale' => 'xx']);
    }

    public function test_widget_titles_are_saved_and_listed_per_language(): void
    {
        $this->actingAs($this->admin(), 'web')
            ->put('/admin/widgets/sidebar', [
                'content' => [[
                    'widget' => 'recent-posts',
                    'label' => 'Fresh',
                    'translations' => ['vi' => ['label' => 'Bài mới']],
                ]],
            ])
            ->assertRedirect();

        $item = ThemeSidebar::query()->firstOrFail();

        $this->assertSame('Fresh', $item->localizedLabel('en'));
        $this->assertSame('Bài mới', $item->localizedLabel('vi'));

        $this->actingAs($this->admin(), 'web')
            ->get('/admin/widgets')
            ->assertOk()
            ->assertViewHas('content_locales', ['en', 'vi'])
            ->assertViewHas('sidebar_widgets', fn (array $widgets): bool => $widgets['sidebar'][0]['translations']['vi']['label'] === 'Bài mới');
    }

    public function test_customizer_offers_the_content_languages(): void
    {
        $this->actingAs($this->admin(), 'web')
            ->get('/admin/customize')
            ->assertOk()
            ->assertViewHas('contentLocales', ['en', 'vi'])
            ->assertViewHas('defaultLocale', 'en');
    }

    public function test_widget_data_and_block_views_receive_the_translated_text(): void
    {
        $item = ThemeSidebar::create(['sidebar' => 'sidebar', 'widget' => 'recent-posts', 'data' => ['title' => 'News', 'limit' => 3]]);
        $item->translateOrNew('vi')->fields = ['title' => 'Tin tức', 'limit' => 9];
        $item->save();

        $block = $this->page->blocks()->create(['block' => 'hero', 'container' => 'content', 'data' => ['title' => 'Welcome']]);
        $block->translateOrNew('vi')->fields = ['title' => 'Xin chào'];
        $block->save();

        app()->setLocale('vi');

        $this->assertSame(['title' => 'Tin tức', 'limit' => 3], Widget::get('recent-posts')->resolve($item->fresh())['data']);

        $directory = sys_get_temp_dir().'/localized-block-'.uniqid();
        mkdir($directory);
        file_put_contents($directory.'/hero.blade.php', '{{ $block->data[\'title\'] }}');
        view()->addNamespace('fixture', $directory);

        $definition = new PageBlockDefinition('hero', ['view' => 'fixture::hero']);
        $stored = $block->fresh();

        $this->assertSame('Xin chào', $definition->view($stored)->render());
        $this->assertSame('Welcome', $stored->data['title']);

        unlink($directory.'/hero.blade.php');
        rmdir($directory);
    }

    public function test_translations_follow_a_change_of_the_default_language(): void
    {
        $this->saveBlocks([
            'block' => 'hero',
            'data' => ['title' => 'Welcome'],
            'translations' => ['vi' => ['fields' => ['title' => 'Xin chào']]],
        ]);
        app(Setting::class)->set('language', 'vi');

        $block = app(CustomizeCatalog::class)->pageBlocksPayload($this->page->id)['content'][0];

        $this->assertSame('Xin chào', $block['data']['title']);
        $this->assertSame('Welcome', $block['translations']['en']['fields']['title']);
    }

    public function test_json_saves_return_ids_by_submitted_position(): void
    {
        $admin = $this->admin();
        $content = [['widget' => 'unknown'], ['widget' => 'recent-posts', 'label' => 'Fresh']];

        $ids = $this->actingAs($admin, 'web')
            ->putJson('/admin/widgets/sidebar', ['content' => $content])
            ->assertOk()
            ->json('ids');

        $this->assertSame([1 => ThemeSidebar::query()->value('id')], $ids);

        $response = $this->actingAs($admin, 'web')
            ->postJson('/admin/customize', [
                'theme_setting' => ['home_page' => $this->page->id],
                'blocks' => ['content' => [['block' => 'unknown'], ['block' => 'hero']]],
                'blocks_page_id' => $this->page->id,
                'widgets' => ['sidebar' => [['id' => $ids[1], 'widget' => 'recent-posts']]],
            ])
            ->assertOk();

        $this->assertSame($this->page->blocks()->value('id'), $response->json('blocks.content.1'));
        $this->assertSame($ids[1], $response->json('widgets.sidebar.0'));
    }

    private function admin(): User
    {
        return User::factory()->create(['is_super_admin' => true]);
    }

    /**
     * @param  array<string, mixed>  $block
     */
    private function saveBlocks(array $block, string $locale = 'en'): void
    {
        $this->actingAs($this->admin(), 'web')
            ->post('/admin/customize', [
                'locale' => $locale,
                'theme_setting' => ['home_page' => $this->page->id],
                'blocks' => ['content' => [$block]],
                'blocks_page_id' => $this->page->id,
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect();
    }

    /**
     * @return array<string, mixed>
     */
    private function resolvedData(string $locale): array
    {
        app()->setLocale($locale);

        $payload = (new PageBlockRenderer(app(PageBlockContract::class)))->payload($this->page->fresh());

        app()->setLocale('en');

        return $payload['content'][0]['data'];
    }
}

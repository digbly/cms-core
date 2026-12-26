<?php

namespace Digbly\Core\Tests\Unit\Support;

use Digbly\Core\Models\Pages\PageBlock as PageBlockModel;
use Digbly\Core\Models\ThemeSidebar;
use Digbly\Core\Support\Entities\PageBlock;
use Digbly\Core\Support\Entities\PageTemplate;
use Digbly\Core\Support\Entities\Sidebar;
use Digbly\Core\Support\Entities\Widget;
use Digbly\Core\Tests\TestCase;

class EntitiesTest extends TestCase
{
    public function test_widget_supports_any_sidebar_unless_restricted(): void
    {
        $this->assertTrue((new Widget('any'))->supports('footer'));

        $widget = new Widget('restricted', ['only' => ['header']]);

        $this->assertTrue($widget->supports('header'));
        $this->assertFalse($widget->supports('footer'));
    }

    public function test_widget_resolve_merges_defaults_configuration_and_resolver(): void
    {
        $widget = new Widget('recent_posts', [
            'defaults' => ['limit' => 5, 'title' => 'Default'],
            'data' => fn (ThemeSidebar $sidebar, array $data) => ['count' => $data['limit'] * 2],
        ]);
        $sidebar = new ThemeSidebar(['data' => ['limit' => 3]]);

        $payload = $widget->resolve($sidebar);

        $this->assertSame(['limit' => 3, 'title' => 'Default', 'count' => 6], $payload['data']);
        $this->assertSame('Recent Posts', $payload['label']);
        $this->assertSame('recent_posts', $payload['key']);
    }

    public function test_widget_ignores_a_data_resolver_that_is_not_a_closure(): void
    {
        $widget = new Widget('plain', ['data' => 'strlen', 'defaults' => ['a' => 1]]);

        $this->assertSame(['a' => 1], $widget->resolve(new ThemeSidebar)['data']);
    }

    public function test_widget_render(): void
    {
        $sidebar = new ThemeSidebar(['data' => ['title' => '<b>Hi</b>']]);

        $this->assertSame('', (new Widget('no_view'))->render($sidebar));

        $html = (new Widget('viewed', ['view' => 'fixtures::widget']))->render($sidebar)->render();

        $this->assertStringContainsString('&lt;b&gt;Hi&lt;/b&gt;', $html);
    }

    public function test_page_block_resolve_prefers_the_block_label(): void
    {
        $definition = new PageBlock('hero_banner', ['data' => fn () => ['extra' => true]]);

        $block = new PageBlockModel(['data' => ['title' => 'Hi']]);
        $this->assertSame('Hero Banner', $definition->resolve($block)['label']);
        $this->assertSame(['title' => 'Hi', 'extra' => true], $definition->resolve($block)['data']);

        $block->label = 'Custom';
        $this->assertSame('Custom', $definition->resolve($block)['label']);
    }

    public function test_page_block_form_and_view_return_null_when_unavailable(): void
    {
        $block = new PageBlockModel(['block' => 'hero']);

        foreach ([[], ['form' => 'fixtures::missing', 'view' => 'fixtures::missing']] as $options) {
            $definition = new PageBlock('hero', $options);

            $this->assertNull($definition->form());
            $this->assertNull($definition->view($block));
        }
    }

    public function test_page_block_renders_form_and_view(): void
    {
        $definition = new PageBlock('hero', ['form' => 'fixtures::form', 'view' => 'fixtures::block']);

        $this->assertStringContainsString('name="title"', $definition->form(['name' => 'title'])->render());
        $this->assertStringContainsString('hero', $definition->view(new PageBlockModel(['block' => 'hero']))->render());
    }

    public function test_get_returns_the_default_for_unknown_or_null_properties(): void
    {
        $this->assertSame('fallback', (new Sidebar('main'))->get('description', 'fallback'));
        $this->assertSame('fallback', (new PageTemplate('main'))->get('unknown', 'fallback'));
        $this->assertSame([], (new PageTemplate('main'))->blocks);
        $this->assertSame('main', (new Sidebar('main'))->getKey());
    }
}

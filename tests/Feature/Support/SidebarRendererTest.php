<?php

namespace Digbly\Core\Tests\Feature\Support;

use Digbly\Core\Contracts\Widget;
use Digbly\Core\Models\ThemeSidebar;
use Digbly\Core\Support\SidebarRenderer;
use Digbly\Core\Tests\TestCase;

class SidebarRendererTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $widgets = app(Widget::class);
        $widgets->make('text', fn () => ['view' => 'fixtures::widget', 'defaults' => ['title' => 'Default']]);
        $widgets->make('spa', fn () => ['component' => 'Spa', 'only' => ['main']]);
        $widgets->make('bare', fn () => []);
    }

    public function test_an_unconfigured_sidebar_uses_the_supported_widgets(): void
    {
        $renderer = app(SidebarRenderer::class);

        $this->assertSame(['text', 'spa'], array_column($renderer->payload('main'), 'key'));
        $this->assertSame(['text'], array_column($renderer->payload('footer'), 'key'));
        $this->assertSame(['text'], array_column($renderer->render('main'), 'key'));
        $this->assertStringContainsString('<p>Default</p>', $renderer->render('main')[0]['html']);
    }

    public function test_configured_widgets_are_ordered_and_unknown_ones_skipped(): void
    {
        foreach ([['text', 2, 'Second'], ['removed', 0, 'Gone'], ['text', 1, 'First']] as [$widget, $order, $title]) {
            ThemeSidebar::create([
                'sidebar' => 'main',
                'widget' => $widget,
                'display_order' => $order,
                'data' => ['title' => $title],
                'en' => ['label' => $title.' label'],
            ]);
        }

        $rendered = app(SidebarRenderer::class)->render('main');

        $this->assertSame(['First label', 'Second label'], array_column($rendered, 'label'));
        $this->assertStringContainsString('<p>First</p>', $rendered[0]['html']);
    }
}

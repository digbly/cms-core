<?php

namespace Digbly\Core\Tests\Feature\Support;

use Digbly\Core\Contracts\PageBlock;
use Digbly\Core\Models\Pages\Page;
use Digbly\Core\Support\PageBlockRenderer;
use Digbly\Core\Tests\TestCase;

class PageBlockRendererTest extends TestCase
{
    public function test_payload_groups_ordered_blocks_by_container_and_skips_unrenderable_ones(): void
    {
        app(PageBlock::class)->make('hero', fn () => ['view' => 'fixtures::block']);
        app(PageBlock::class)->make('bare', fn () => []);

        $page = Page::create(['status' => 'published']);

        foreach ([['hero', 'top', 2, 'b'], ['hero', 'top', 1, 'a'], ['hero', 'bottom', 1, 'c'], ['bare', 'top', 0, 'x'], ['unknown', 'top', 0, 'y']] as [$block, $container, $order, $name]) {
            $page->blocks()->create([
                'block' => $block,
                'container' => $container,
                'display_order' => $order,
                'data' => ['name' => $name],
            ]);
        }

        $payload = app(PageBlockRenderer::class)->payload($page);

        $this->assertEqualsCanonicalizing(['top', 'bottom'], array_keys($payload));
        $this->assertSame(['a', 'b'], array_column(array_column($payload['top'], 'data'), 'name'));
        $this->assertNotEmpty($payload['top'][0]['id']);
    }

    public function test_a_page_without_blocks_has_an_empty_payload(): void
    {
        $this->assertSame([], app(PageBlockRenderer::class)->payload(Page::create(['status' => 'draft'])));
    }
}

<?php

namespace Digbly\Core\Admin\Actions\Widget;

use Digbly\Core\Facades\Widget;
use Digbly\Core\Models\ThemeSidebar;
use Illuminate\Support\Facades\DB;

/**
 * Sync the ordered widgets attached to a sidebar: update or create the entries
 * the builder kept, then delete the ones it dropped.
 *
 * Unknown widgets and widgets that do not support the sidebar are ignored, so
 * callers (standalone widget screen, customizer) can pass raw input safely.
 */
class UpdateSidebarWidgets
{
    /**
     * @param  array<int, array<string, mixed>>  $contents
     */
    public function handle(string $sidebar, array $contents, string $locale): void
    {
        DB::transaction(function () use ($sidebar, $contents, $locale): void {
            $order = 1;
            $keptIds = [];

            foreach ($contents as $content) {
                if (! is_array($content) || empty($content['widget'])) {
                    continue;
                }

                $widgetKey = $content['widget'];
                $widget = Widget::get($widgetKey);

                if ($widget === null || ! $widget->supports($sidebar)) {
                    continue;
                }

                $attributes = [
                    'sidebar' => $sidebar,
                    'widget' => $widgetKey,
                    'display_order' => $order,
                ];

                $existing = ! empty($content['id'])
                    ? ThemeSidebar::query()
                        ->where('sidebar', $sidebar)
                        ->find($content['id'])
                    : null;

                $item = $existing ?? new ThemeSidebar;
                $item->fill($attributes);
                $item->fillContent($content, $widget->translatable, $locale, $widget->label);
                $item->save();

                $keptIds[] = $item->id;
                $order++;
            }

            ThemeSidebar::query()
                ->whereSidebar($sidebar)
                ->whereNotIn('id', $keptIds)
                ->delete();
        });
    }
}

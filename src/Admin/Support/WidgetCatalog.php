<?php

namespace Digbly\Core\Admin\Support;

use Digbly\Core\Admin\Http\Resources\SidebarResource;
use Digbly\Core\Admin\Http\Resources\SidebarWidgetResource;
use Digbly\Core\Admin\Http\Resources\WidgetResource;
use Digbly\Core\Facades\Sidebar;
use Digbly\Core\Facades\Widget;
use Digbly\Core\Models\Language;
use Digbly\Core\Models\ThemeSidebar;

/**
 * Read model for the widget manager: the widgets available on the
 * site, the sidebars they can be attached to, and the current assignments.
 */
class WidgetCatalog
{
    /**
     * @return array{
     *     widgets: array<int, array<string, mixed>>,
     *     sidebars: array<int, array<string, mixed>>,
     *     sidebar_widgets: array<string, array<int, array<string, mixed>>>,
     *     locale: string,
     *     content_locales: list<string>,
     *     default_locale: string
     * }
     */
    public function payload(): array
    {
        $sidebars = Sidebar::all()
            ->map(fn ($sidebar) => [
                'key' => $sidebar->getKey(),
                'label' => $sidebar->label,
                'description' => $sidebar->description,
            ])
            ->values();

        $widgets = Widget::all()
            ->map(fn ($widget) => [
                'key' => $widget->getKey(),
                'label' => $widget->label,
                'description' => $widget->description,
                'only' => $widget->only,
            ])
            ->values();

        $items = ThemeSidebar::query()
            ->with('translations')
            ->ordered()
            ->get();

        $sidebarWidgets = $sidebars->mapWithKeys(function (array $sidebar) use ($items) {
            $group = $items
                ->where('sidebar', $sidebar['key'])
                ->values()
                ->map(fn (ThemeSidebar $item) => SidebarWidgetResource::make($item)->resolve())
                ->all();

            return [$sidebar['key'] => $group];
        });

        $default = Language::default();

        return [
            'widgets' => WidgetResource::collection($widgets)->resolve(),
            'sidebars' => SidebarResource::collection($sidebars)->resolve(),
            'sidebar_widgets' => $sidebarWidgets->all(),
            'locale' => app()->getLocale(),
            'content_locales' => array_values(array_unique([$default, ...Language::formLocales()])),
            'default_locale' => $default,
        ];
    }
}

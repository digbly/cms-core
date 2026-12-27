<?php

namespace Digbly\Core\Admin\Http\Controllers\Admin;

use Digbly\Core\Admin\Actions\Customize\UpdateCustomize;
use Digbly\Core\Admin\Enums\ThemePermission;
use Digbly\Core\Admin\Http\Controllers\Admin\Concerns\AuthorizesAdmin;
use Digbly\Core\Admin\Http\Requests\Admin\Customize\SettingRequest;
use Digbly\Core\Admin\Support\CustomizeCatalog;
use Digbly\Core\Admin\Support\MediaPreviewResolver;
use Digbly\Core\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CustomizeController extends Controller
{
    use AuthorizesAdmin;

    public function index(Request $request, CustomizeCatalog $catalog): View
    {
        $customize = $catalog->index();
        $settings = $customize['settings']['setting'] ?? [];

        $previews = app(MediaPreviewResolver::class)->byId([
            $settings['logo'] ?? null,
            $settings['favicon'] ?? null,
        ]);

        return view('admin::customize.index', [
            ...$customize,
            ...$catalog->widgets(),
            'media' => [
                'logo' => $previews[$settings['logo'] ?? ''] ?? null,
                'favicon' => $previews[$settings['favicon'] ?? ''] ?? null,
            ],
            'abilities' => [
                'update' => $this->allows($request, ThemePermission::Update->value),
            ],
        ]);
    }

    public function update(SettingRequest $request): RedirectResponse|JsonResponse
    {
        $data = $request->validated();

        $saved = app(UpdateCustomize::class)->handle(
            $data['setting'] ?? [],
            $data['theme_setting'] ?? [],
            $data['locale'] ?? app()->getLocale(),
            $request->has('blocks') ? (array) $request->input('blocks', []) : null,
            $request->has('widgets') ? (array) $request->input('widgets', []) : null,
            $request->filled('blocks_page_id') ? (string) $request->input('blocks_page_id') : null,
        );

        $message = __('admin.customize.notices.saved');

        // The customizer stays open, so it needs the ids of the new items.
        return $request->expectsJson()
            ? response()->json(['message' => $message, ...$saved])
            : back()->with('success', $message);
    }

    /**
     * JSON feed of a page's blocks, fetched when the homepage picker changes.
     */
    public function pageBlocks(string $page): JsonResponse
    {
        return response()->json(app(CustomizeCatalog::class)->pageBlocks($page));
    }
}

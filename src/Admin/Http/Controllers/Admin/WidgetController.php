<?php

namespace Digbly\Core\Admin\Http\Controllers\Admin;

use Digbly\Core\Admin\Actions\Widget\UpdateSidebarWidgets;
use Digbly\Core\Admin\Enums\WidgetPermission;
use Digbly\Core\Admin\Http\Controllers\Admin\Concerns\AuthorizesAdmin;
use Digbly\Core\Admin\Http\Requests\Admin\WidgetUpdateRequest;
use Digbly\Core\Admin\Support\WidgetCatalog;
use Digbly\Core\Facades\Sidebar;
use Digbly\Core\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WidgetController extends Controller
{
    use AuthorizesAdmin;

    public function index(Request $request, WidgetCatalog $catalog): View
    {
        return view('admin::widgets.index', [
            'title' => __('admin.widgets.title'),
            ...$catalog->payload(),
            'abilities' => [
                'update' => $this->allows($request, WidgetPermission::Update->value),
            ],
        ]);
    }

    public function update(WidgetUpdateRequest $request, string $sidebar): RedirectResponse|JsonResponse
    {
        abort_if(Sidebar::get($sidebar) === null, 404);

        $ids = app(UpdateSidebarWidgets::class)->handle(
            $sidebar,
            $request->input('content', []),
            $request->validated('locale') ?? app()->getLocale(),
        );

        $message = __('admin.widgets.notices.saved');

        // Saving in place keeps the unsaved changes of the other sidebars.
        return $request->expectsJson()
            ? response()->json(['message' => $message, 'ids' => $ids])
            : back()->with('success', $message);
    }
}

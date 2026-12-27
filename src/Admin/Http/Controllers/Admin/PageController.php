<?php

namespace Digbly\Core\Admin\Http\Controllers\Admin;

use Digbly\Core\Admin\Enums\PagePermission;
use Digbly\Core\Admin\Http\Controllers\Admin\Concerns\AuthorizesAdmin;
use Digbly\Core\Admin\Http\Requests\Admin\IndexPageRequest;
use Digbly\Core\Admin\Http\Requests\Admin\PageRequest;
use Digbly\Core\Admin\Http\Resources\PageResource;
use Digbly\Core\Blog\Http\Controllers\Concerns\SyncsTranslations;
use Digbly\Core\Enums\PageStatus;
use Digbly\Core\Facades\PageTemplate;
use Digbly\Core\Http\Controllers\Controller;
use Digbly\Core\Models\Language;
use Digbly\Core\Models\Pages\Page;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;

class PageController extends Controller
{
    use AuthorizesAdmin;
    use SyncsTranslations;

    public function index(IndexPageRequest $request): View
    {
        $filters = $request->validated();

        $query = Page::query()
            ->withTranslation()
            ->when(
                $filters['search'] ?? null,
                fn (Builder $query, string $search) => $query->whereHas(
                    'translations',
                    fn (Builder $query) => $query->where('title', 'like', "%{$search}%")
                        ->orWhere('slug', 'like', "%{$search}%")
                )
            )
            ->when($filters['status'] ?? null, fn (Builder $query, string $status) => $query->where('status', $status))
            ->orderByDesc('created_at');

        $pages = apply_filters('page.query', $query, $filters)
            ->paginate((int) ($filters['per_page'] ?? 15))
            ->withQueryString()
            ->through(fn (Page $page): array => PageResource::make($page)->resolve());

        return view('admin::pages.index', [
            'title' => __('admin.pages.title'),
            'pages' => $pages,
            'filters' => [
                'search' => $filters['search'] ?? null,
                'status' => $filters['status'] ?? null,
            ],
            'abilities' => [
                'create' => $this->allows($request, PagePermission::Create->value),
                'update' => $this->allows($request, PagePermission::Update->value),
                'delete' => $this->allows($request, PagePermission::Delete->value),
            ],
        ]);
    }

    public function create(): View
    {
        return view('admin::pages.form', [
            'title' => __('admin.pages.form.createTitle'),
            'page' => null,
            'templates' => $this->templates(),
            'locales' => $this->locales(),
        ]);
    }

    public function edit(Page $page): View
    {
        return view('admin::pages.form', [
            'title' => __('admin.pages.form.editTitle'),
            'page' => PageResource::make($page->load('translations'))->resolve(),
            'templates' => $this->templates(),
            'locales' => $this->locales(),
        ]);
    }

    public function store(PageRequest $request): RedirectResponse
    {
        $data = apply_filters('page.data', $request->validated(), null);

        DB::transaction(function () use ($data): void {
            $page = Page::create([
                'status' => $data['status'] ?? PageStatus::Published->value,
                'template' => $data['template'] ?? null,
            ]);

            $this->syncTranslations($page, $data['translations']);
            $page->unsetRelation('translations');

            do_action('page.created', $page, $data);
        });

        return back()->with('success', __('admin.pages.notices.created'));
    }

    public function update(PageRequest $request, Page $page): RedirectResponse
    {
        $data = apply_filters('page.data', $request->validated(), $page);

        DB::transaction(function () use ($page, $data): void {
            $page->status = $data['status'] ?? $page->status?->value ?? PageStatus::Published->value;

            if (array_key_exists('template', $data)) {
                $page->template = $data['template'];
            }

            $page->save();

            $this->syncTranslations($page, $data['translations']);
            $page->unsetRelation('translations');

            do_action('page.updated', $page, $data);
        });

        return back()->with('success', __('admin.pages.notices.updated'));
    }

    public function destroy(Page $page): RedirectResponse
    {
        DB::transaction(function () use ($page): void {
            $page->delete();

            do_action('page.deleted', $page);
        });

        return back()->with('success', __('admin.pages.notices.deleted'));
    }

    /**
     * @return array<int, array{key: string, label: string}>
     */
    protected function templates(): array
    {
        return PageTemplate::all()
            ->map(fn ($template, string $key): array => [
                'key' => $key,
                'label' => (string) $template->get('label', $key),
            ])
            ->values()
            ->all();
    }

    /**
     * Site languages, used to build the translation tabs, default first.
     *
     * @return list<string>
     */
    protected function locales(): array
    {
        return Language::tabCodes() ?: ['en', 'vi'];
    }
}

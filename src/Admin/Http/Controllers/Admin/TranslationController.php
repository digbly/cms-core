<?php

namespace Digbly\Core\Admin\Http\Controllers\Admin;

use Digbly\Core\Admin\Actions\Language\UpdateTranslations;
use Digbly\Core\Admin\Enums\LanguagePermission;
use Digbly\Core\Admin\Http\Controllers\Admin\Concerns\AuthorizesAdmin;
use Digbly\Core\Admin\Http\Requests\Admin\UpdateTranslationsRequest;
use Digbly\Core\Admin\Support\TranslationCatalog;
use Digbly\Core\Http\Controllers\Controller;
use Digbly\Core\Models\Language;
use Digbly\Core\Models\LanguageLine;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

class TranslationController extends Controller
{
    use AuthorizesAdmin;

    protected const PER_PAGE = 50;

    public function index(Request $request, Language $language, TranslationCatalog $catalog): View
    {
        $groups = $catalog->groups();
        $group = $request->string('group')->toString();
        $group = in_array($group, $groups, true) ? $group : ($groups[0] ?? '');
        $search = $request->string('search')->toString();

        $reference = $catalog->reference($group, $language->code);
        $files = $catalog->lines($group, $language->code);
        $overrides = LanguageLine::query()
            ->where('group', $group)
            ->get()
            ->mapWithKeys(fn (LanguageLine $line): array => [$line->key => $line->text[$language->code] ?? null])
            ->filter(fn (?string $value): bool => $value !== null);

        $rows = collect($reference)
            ->map(fn (string $source, string|int $key): array => [
                'key' => (string) $key,
                'reference' => $source,
                'file' => $files[$key] ?? '',
                'value' => $overrides->get($key, $files[$key] ?? ''),
                'overridden' => $overrides->has($key),
            ])
            ->when($search !== '', fn ($rows) => $rows->filter(
                fn (array $row): bool => mb_stripos($row['key'].' '.$row['reference'].' '.$row['value'], $search) !== false
            ))
            ->values();

        $page = LengthAwarePaginator::resolveCurrentPage();

        return view('admin::languages.translations', [
            'title' => __('admin.languages.translations.title', ['name' => $language->name]),
            'language' => $language,
            'groups' => $groups,
            'group' => $group,
            'search' => $search,
            'lines' => (new LengthAwarePaginator(
                $rows->forPage($page, self::PER_PAGE)->values(),
                $rows->count(),
                self::PER_PAGE,
                $page,
                ['path' => $request->url()]
            ))->withQueryString(),
            'canUpdate' => $this->allows($request, LanguagePermission::Update->value),
        ]);
    }

    public function update(
        UpdateTranslationsRequest $request,
        Language $language,
        UpdateTranslations $action
    ): RedirectResponse {
        $action->handle($request->validated('group'), $language->code, $request->validated('lines'));

        do_action('translations.updated', $language, $request->validated('group'));

        return back()->with('success', __('admin.languages.notices.translationsSaved'));
    }
}

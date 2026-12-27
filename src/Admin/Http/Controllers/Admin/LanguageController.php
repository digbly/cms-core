<?php

namespace Digbly\Core\Admin\Http\Controllers\Admin;

use Digbly\Core\Admin\Actions\Language\SetDefaultLanguage;
use Digbly\Core\Admin\Enums\LanguagePermission;
use Digbly\Core\Admin\Http\Controllers\Admin\Concerns\AuthorizesAdmin;
use Digbly\Core\Admin\Http\Requests\Admin\StoreLanguageRequest;
use Digbly\Core\Admin\Http\Requests\Admin\UpdateLanguageRequest;
use Digbly\Core\Admin\Support\LanguageCatalog;
use Digbly\Core\Http\Controllers\Controller;
use Digbly\Core\Models\Language;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class LanguageController extends Controller
{
    use AuthorizesAdmin;

    public function index(Request $request, LanguageCatalog $catalog): View
    {
        $languages = Language::query()->orderBy('id')->get();

        return view('admin::languages.index', [
            'title' => __('admin.languages.title'),
            'languages' => $languages,
            'defaultCode' => Language::default(),
            'fallbackCode' => (string) config('translatable.fallback_locale'),
            'options' => array_diff_key($catalog->options(), $languages->keyBy('code')->all()),
            'abilities' => [
                'create' => $this->allows($request, LanguagePermission::Create->value),
                'update' => $this->allows($request, LanguagePermission::Update->value),
                'delete' => $this->allows($request, LanguagePermission::Delete->value),
            ],
        ]);
    }

    public function store(StoreLanguageRequest $request): RedirectResponse
    {
        $language = Language::create($request->validated());

        do_action('language.created', $language);

        return back()->with('success', __('admin.languages.notices.created'));
    }

    public function update(UpdateLanguageRequest $request, Language $language): RedirectResponse
    {
        $language->update($request->validated());

        do_action('language.updated', $language);

        return back()->with('success', __('admin.languages.notices.updated'));
    }

    public function setDefault(Language $language, SetDefaultLanguage $action): RedirectResponse
    {
        $action->handle($language);

        return back()->with('success', __('admin.languages.notices.defaultChanged'));
    }

    /**
     * Stored translations are kept, so adding the same code again restores them.
     */
    public function destroy(Language $language): RedirectResponse
    {
        if ($language->code === Language::default()) {
            throw ValidationException::withMessages([
                'language' => __('admin.languages.errors.deleteDefault'),
            ]);
        }

        if ($language->code === config('translatable.fallback_locale')) {
            throw ValidationException::withMessages([
                'language' => __('admin.languages.errors.deleteFallback'),
            ]);
        }

        $language->delete();

        do_action('language.deleted', $language);

        return back()->with('success', __('admin.languages.notices.deleted'));
    }
}

<?php

namespace Digbly\Core\Admin\Actions\Language;

use Digbly\Core\Contracts\Setting as SettingContract;
use Digbly\Core\Models\Language;
use Illuminate\Support\Facades\DB;

/**
 * Keeps the `is_default` column and the `language` setting pointing at the same
 * language.
 */
class SetDefaultLanguage
{
    public function __construct(
        protected SettingContract $settings
    ) {
        //
    }

    public function handle(Language $language): void
    {
        DB::transaction(function () use ($language): void {
            $this->markDefault($language->code);

            $this->settings->set('language', $language->code);
        });
    }

    /**
     * Move the `is_default` flag without touching the setting.
     */
    public function markDefault(string $code): void
    {
        Language::query()->where('code', '!=', $code)->update(['is_default' => false]);
        Language::query()->where('code', $code)->update(['is_default' => true]);
    }
}

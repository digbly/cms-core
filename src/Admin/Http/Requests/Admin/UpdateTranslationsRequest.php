<?php

namespace Digbly\Core\Admin\Http\Requests\Admin;

use Digbly\Core\Admin\Support\TranslationCatalog;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTranslationsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'group' => ['required', 'string', Rule::in(app(TranslationCatalog::class)->groups())],
            'lines' => ['required', 'array'],
            'lines.*.key' => ['required', 'string'],
            'lines.*.value' => ['nullable', 'string', 'max:5000'],
        ];
    }
}

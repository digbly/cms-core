<?php

namespace Digbly\Core\Admin\Http\Requests\Admin;

use Digbly\Core\Admin\Support\LanguageCatalog;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreLanguageRequest extends FormRequest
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
            'code' => [
                'required',
                'string',
                Rule::in(array_keys(app(LanguageCatalog::class)->options())),
                Rule::unique('languages', 'code'),
            ],
            'name' => ['required', 'string', 'max:100'],
        ];
    }
}

<?php

namespace Digbly\Core\Admin\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

/**
 * The code is immutable because every stored translation is keyed by it.
 */
class UpdateLanguageRequest extends FormRequest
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
            'name' => ['required', 'string', 'max:100'],
        ];
    }
}

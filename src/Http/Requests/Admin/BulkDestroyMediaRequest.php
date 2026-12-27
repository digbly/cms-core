<?php

namespace Digbly\Core\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class BulkDestroyMediaRequest extends FormRequest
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
            'ids' => ['required', 'array', 'max:100'],
            'ids.*' => ['required', 'uuid', 'distinct'],
        ];
    }
}

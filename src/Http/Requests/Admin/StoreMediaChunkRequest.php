<?php

namespace Digbly\Core\Http\Requests\Admin;

use Digbly\Core\Admin\Support\MediaUploadSettings;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;

class StoreMediaChunkRequest extends FormRequest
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
            'upload_id' => ['required', 'uuid'],
            'chunk_index' => ['required', 'integer', 'min:0', 'lt:total_chunks'],
            'total_chunks' => ['required', 'integer', 'min:1'],
            'file_name' => [
                'required',
                'string',
                'max:200',
                function (string $attribute, mixed $value, callable $fail): void {
                    $extension = strtolower(pathinfo((string) $value, PATHINFO_EXTENSION));

                    if (! in_array($extension, MediaUploadSettings::EXTENSIONS, true)) {
                        $fail('validation.mimes')->translate(['values' => implode(', ', MediaUploadSettings::EXTENSIONS)]);
                    }
                },
            ],
            'file_size' => ['required', 'integer', 'min:1', 'max:'.MediaUploadSettings::maxFileSize()],
            'chunk' => ['required', 'file'],
        ];
    }

    /**
     * Every chunk must have exactly the size announced by the file size, which
     * bounds the space a single upload can take.
     *
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $size = (int) $this->input('file_size');
                $chunkSize = MediaUploadSettings::chunkSize();
                $total = (int) ceil($size / $chunkSize);
                $index = (int) $this->input('chunk_index');
                $expected = $index === $total - 1 ? $size - $chunkSize * ($total - 1) : $chunkSize;

                if ((int) $this->input('total_chunks') !== $total || $this->file('chunk')->getSize() !== $expected) {
                    $validator->errors()->add('chunk', __('validation.uploaded', ['attribute' => 'chunk']));
                }
            },
        ];
    }
}

<?php

namespace Digbly\Core\Installer\Http\Requests;

use Digbly\Core\Installer\DatabaseConfigurator;
use Digbly\Core\Installer\Installation;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class InstallRequest extends FormRequest
{
    protected ?bool $databaseConfigured = null;

    public function authorize(): bool
    {
        return true;
    }

    public function databaseConfigured(): bool
    {
        if ($this->databaseConfigured === null) {
            $this->databaseConfigured = app(Installation::class)->databaseConfigured();
        }

        return $this->databaseConfigured;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email:rfc', 'max:255'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ];

        if ($this->databaseConfigured()) {
            return $rules;
        }

        return array_merge($rules, [
            'db_connection' => ['required', 'string', Rule::in(DatabaseConfigurator::DRIVERS)],
            'db_host' => ['nullable', 'required_unless:db_connection,sqlite', 'string', 'max:255'],
            'db_port' => ['nullable', 'integer', 'between:1,65535'],
            'db_database' => ['required', 'string', 'max:2048', Rule::notIn([':memory:'])],
            'db_username' => ['nullable', 'required_unless:db_connection,sqlite', 'string', 'max:255'],
            'db_password' => ['nullable', 'string', 'max:255'],
        ]);
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'db_connection.required' => __('installer::installer.errors.databaseConnectionRequired'),
            'db_connection.in' => __('installer::installer.errors.databaseConnectionUnsupported'),
            'db_database.required' => __('installer::installer.errors.databaseRequired'),
            'db_database.not_in' => __('installer::installer.errors.databaseNotPersistent'),
        ];
    }

    /**
     * Redirect back to the installer without flashing secrets.
     */
    protected function failedValidation(Validator $validator): void
    {
        $response = redirect()
            ->route('install')
            ->withInput($this->except(['password', 'password_confirmation', 'db_password', '_token']))
            ->withErrors($validator->errors(), $this->errorBag);

        throw (new ValidationException($validator, $response))->errorBag($this->errorBag);
    }
}

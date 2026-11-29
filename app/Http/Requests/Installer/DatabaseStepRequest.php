<?php

namespace App\Http\Requests\Installer;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DatabaseStepRequest extends FormRequest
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
        $isSqlite = $this->input('connection') === 'sqlite';

        return [
            'connection' => ['required', Rule::in(['sqlite', 'mysql', 'mariadb', 'pgsql', 'sqlsrv'])],
            'host' => ['nullable', 'string', 'max:255', Rule::requiredIf(! $isSqlite)],
            'port' => ['nullable', 'integer', 'between:1,65535'],
            'database' => ['nullable', 'string', 'max:500', Rule::requiredIf(! $isSqlite)],
            'username' => ['nullable', 'string', 'max:255'],
            'password' => ['nullable', 'string', 'max:255'],
        ];
    }
}

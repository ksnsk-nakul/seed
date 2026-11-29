<?php

namespace App\Http\Requests\Installer;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ServicesStepRequest extends FormRequest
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
        $smtp = $this->input('mail_mailer') === 'smtp';

        $redis = in_array($this->input('cache_store'), ['redis'], true)
            || $this->input('queue_connection') === 'redis'
            || $this->input('session_driver') === 'redis';

        return [
            'cache_store' => ['required', Rule::in(['database', 'file', 'redis', 'memcached', 'array'])],
            'queue_connection' => ['required', Rule::in(['database', 'redis', 'sync'])],
            'session_driver' => ['required', Rule::in(['database', 'file', 'redis', 'cookie'])],
            'mail_mailer' => ['required', Rule::in(['log', 'smtp', 'array', 'ses', 'postmark', 'resend', 'mailgun'])],
            'mail_from_address' => ['required', 'email', 'max:255'],
            'mail_from_name' => ['required', 'string', 'max:255'],

            'mail_host' => ['nullable', 'string', 'max:255', Rule::requiredIf($smtp)],
            'mail_port' => ['nullable', 'integer', 'between:1,65535', Rule::requiredIf($smtp)],
            'mail_username' => ['nullable', 'string', 'max:255'],
            'mail_password' => ['nullable', 'string', 'max:255'],
            'mail_encryption' => ['nullable', Rule::in(['none', 'tls', 'ssl']), Rule::requiredIf($smtp)],

            'redis_host' => ['nullable', 'string', 'max:255', Rule::requiredIf($redis)],
            'redis_port' => ['nullable', 'integer', 'between:1,65535', Rule::requiredIf($redis)],
            'redis_password' => ['nullable', 'string', 'max:255'],

            'cron_acknowledged' => ['accepted'],
        ];
    }
}

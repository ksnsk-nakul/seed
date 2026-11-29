<?php

namespace App\Actions\Settings;

use App\Support\Settings\Branding;
use App\Support\Settings\SettingsRepository;
use Illuminate\Http\UploadedFile;

final class UpdateApplicationSettings
{
    public function __construct(
        private readonly SettingsRepository $settings,
        private readonly Branding $branding,
    ) {}

    /**
     * Update application-level settings. Database connection values are not
     * part of this payload and can never be changed here.
     *
     * @param  array<string, mixed>  $data
     */
    public function update(array $data, ?UploadedFile $logo, ?UploadedFile $favicon): void
    {
        $this->settings->setMany([
            'app.name' => (string) $data['name'],
            'app.url' => (string) $data['url'],
            'app.timezone' => (string) $data['timezone'],
            'mail.from_address' => (string) $data['mail_from_address'],
            'mail.from_name' => (string) $data['mail_from_name'],
        ]);

        $this->replace('logo', $logo, (bool) ($data['remove_logo'] ?? false));
        $this->replace('favicon', $favicon, (bool) ($data['remove_favicon'] ?? false));

        config([
            'app.name' => (string) $data['name'],
            'app.url' => (string) $data['url'],
            'app.timezone' => (string) $data['timezone'],
        ]);

        date_default_timezone_set((string) $data['timezone']);
    }

    private function replace(string $kind, ?UploadedFile $file, bool $remove): void
    {
        $key = 'app.'.$kind.'_path';

        if ($remove) {
            $this->branding->delete($this->settings->get($key));
            $this->settings->forget($key);

            return;
        }

        if ($file === null) {
            return;
        }

        $this->branding->delete($this->settings->get($key));
        $this->settings->set($key, $this->branding->store($file, $kind));
    }
}

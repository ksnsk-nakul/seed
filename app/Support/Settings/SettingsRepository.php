<?php

namespace App\Support\Settings;

use App\Models\Setting;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Reads and writes persisted application settings.
 *
 * The repository is bound as a singleton so a request only reads the settings
 * table once. Every write clears the in-memory copy, which keeps the installer
 * and the settings screens consistent within a single request.
 */
final class SettingsRepository
{
    /** @var array<string, mixed>|null */
    private ?array $memo = null;

    /**
     * @return array<string, mixed>
     */
    public function all(): array
    {
        if ($this->memo !== null) {
            return $this->memo;
        }

        try {
            if (! Schema::hasTable('settings')) {
                // The table may be created later in the same process (for
                // example during installation), so do not memoize this miss.
                return [];
            }

            $this->memo = Setting::query()
                ->get()
                ->mapWithKeys(fn (Setting $setting): array => [
                    $setting->key => $this->cast($setting->value, $setting->type),
                ])
                ->all();
        } catch (Throwable) {
            // The database may not be reachable yet (for example before the
            // installer has run). Fall back to config defaults.
            return [];
        }

        return $this->memo;
    }

    public function get(string $key, mixed $default = null): mixed
    {
        return $this->all()[$key] ?? $default;
    }

    public function has(string $key): bool
    {
        return array_key_exists($key, $this->all());
    }

    public function set(string $key, mixed $value, string $type = 'string'): void
    {
        Setting::query()->updateOrCreate(
            ['key' => $key],
            ['value' => $this->serialize($value, $type), 'type' => $type],
        );

        $this->memo = null;
    }

    public function forget(string $key): void
    {
        Setting::query()->where('key', $key)->delete();

        $this->memo = null;
    }

    /**
     * @param  array<string, mixed>  $values
     */
    public function setMany(array $values): void
    {
        foreach ($values as $key => $value) {
            $this->set($key, $value);
        }
    }

    private function serialize(mixed $value, string $type): ?string
    {
        return match ($type) {
            'boolean' => $value ? '1' : '0',
            'json', 'array' => $this->encode($value),
            default => $value === null ? null : (string) $value,
        };
    }

    private function encode(mixed $value): ?string
    {
        $encoded = json_encode($value, JSON_UNESCAPED_SLASHES);

        return $encoded === false ? null : $encoded;
    }

    private function cast(?string $value, string $type): mixed
    {
        if ($value === null) {
            return null;
        }

        return match ($type) {
            'boolean' => (bool) $value,
            'integer' => (int) $value,
            'json', 'array' => json_decode($value, true),
            default => $value,
        };
    }
}

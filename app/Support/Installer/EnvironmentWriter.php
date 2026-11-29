<?php

namespace App\Support\Installer;

use Illuminate\Support\Facades\File;

final class EnvironmentWriter
{
    public function __construct(private readonly string $path) {}

    /**
     * Update or append the given keys without touching unrelated lines.
     *
     * @param  array<string, string|int|bool|null>  $values
     */
    public function set(array $values): void
    {
        $contents = File::exists($this->path)
            ? File::get($this->path)
            : File::get(base_path('.env.example'));

        foreach ($values as $key => $value) {
            $line = $key.'='.$this->format($value);
            $pattern = '/^'.preg_quote($key, '/').'=.*$/m';

            if (preg_match($pattern, $contents) === 1) {
                $contents = (string) preg_replace_callback(
                    $pattern,
                    static fn (): string => $line,
                    $contents,
                    1,
                );
            } else {
                $contents = rtrim($contents).PHP_EOL.$line.PHP_EOL;
            }
        }

        File::put($this->path, $contents);
    }

    private function format(string|int|bool|null $value): string
    {
        $value = $value === null ? '' : (string) $value;

        if ($value === '') {
            return '';
        }

        if (preg_match('/[\s#"\'\\\\]/', $value) === 1) {
            return '"'.addcslashes($value, "\\\"\n\r").'"';
        }

        return $value;
    }
}

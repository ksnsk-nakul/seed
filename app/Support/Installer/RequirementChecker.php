<?php

namespace App\Support\Installer;

use Illuminate\Support\Facades\File;

final class RequirementChecker
{
    /**
     * @return array{
     *     checks: array<int, array{key: string, label: string, status: string, value: string, message: string, required: bool}>,
     *     summary: array<string, int>
     * }
     */
    public function check(): array
    {
        $checks = [
            $this->phpVersion(),
            ...$this->extensions(),
            $this->dependencies(),
            $this->frontEndBuild(),
            $this->appKey(),
            ...$this->writablePaths(),
            ...$this->phpLimits(),
        ];

        $summary = ['ok' => 0, 'warning' => 0, 'error' => 0];

        foreach ($checks as $check) {
            $summary[$check['status']]++;
        }

        return ['checks' => $checks, 'summary' => $summary];
    }

    /**
     * @return array{key: string, label: string, status: string, value: string, message: string, required: bool}
     */
    private function phpVersion(): array
    {
        $status = version_compare(PHP_VERSION, '8.3.0', '>=') ? 'ok' : 'error';
        $message = $status === 'ok'
            ? 'PHP 8.3 or newer is installed.'
            : 'PHP 8.3 or newer is required.';

        if ($status === 'ok' && version_compare(PHP_VERSION, '8.5.0', '>=')) {
            $message .= ' PHP 8.4 is the recommended production version; newer versions are supported.';
        }

        return [
            'key' => 'php',
            'label' => 'PHP version',
            'status' => $status,
            'value' => PHP_VERSION,
            'message' => $message,
            'required' => true,
        ];
    }

    /**
     * @return array<int, array{key: string, label: string, status: string, value: string, message: string, required: bool}>
     */
    private function extensions(): array
    {
        $required = [
            'bcmath', 'ctype', 'curl', 'dom', 'fileinfo', 'json', 'mbstring',
            'openssl', 'pcre', 'pdo', 'tokenizer', 'xml', 'xmlwriter', 'zip',
        ];

        $recommended = ['intl', 'gd', 'pcntl', 'redis', 'sqlite3'];

        $checks = [];

        foreach ($required as $extension) {
            $loaded = extension_loaded($extension);

            $checks[] = [
                'key' => 'ext-'.$extension,
                'label' => 'PHP extension: '.$extension,
                'status' => $loaded ? 'ok' : 'error',
                'value' => $loaded ? 'loaded' : 'missing',
                'message' => $loaded ? 'The extension is available.' : 'Install the '.$extension.' extension.',
                'required' => true,
            ];
        }

        foreach ($recommended as $extension) {
            $loaded = extension_loaded($extension);

            $checks[] = [
                'key' => 'ext-'.$extension,
                'label' => 'PHP extension: '.$extension,
                'status' => $loaded ? 'ok' : 'warning',
                'value' => $loaded ? 'loaded' : 'missing',
                'message' => $loaded
                    ? 'The extension is available.'
                    : 'Recommended for some database, image, or queue drivers.',
                'required' => false,
            ];
        }

        return $checks;
    }

    /**
     * @return array{key: string, label: string, status: string, value: string, message: string, required: bool}
     */
    private function dependencies(): array
    {
        $exists = File::exists(base_path('vendor/autoload.php'));

        return [
            'key' => 'dependencies',
            'label' => 'Composer dependencies',
            'status' => $exists ? 'ok' : 'error',
            'value' => $exists ? 'installed' : 'missing',
            'message' => $exists
                ? 'The vendor directory is present.'
                : 'Run composer install before continuing.',
            'required' => true,
        ];
    }

    /**
     * @return array{key: string, label: string, status: string, value: string, message: string, required: bool}
     */
    private function frontEndBuild(): array
    {
        $exists = File::exists(public_path('build/manifest.json'));

        return [
            'key' => 'assets',
            'label' => 'Front-end assets',
            'status' => $exists ? 'ok' : 'warning',
            'value' => $exists ? 'built' : 'missing',
            'message' => $exists
                ? 'The Vite manifest is present.'
                : 'Run npm install && npm run build to compile the front end.',
            'required' => false,
        ];
    }

    /**
     * @return array{key: string, label: string, status: string, value: string, message: string, required: bool}
     */
    private function appKey(): array
    {
        $set = filled(config('app.key'));

        return [
            'key' => 'app-key',
            'label' => 'Application key',
            'status' => $set ? 'ok' : 'warning',
            'value' => $set ? 'set' : 'missing',
            'message' => $set
                ? 'Encrypted data and sessions can be secured.'
                : 'The installer will generate a key for you.',
            'required' => false,
        ];
    }

    /**
     * @return array<int, array{key: string, label: string, status: string, value: string, message: string, required: bool}>
     */
    private function writablePaths(): array
    {
        $paths = [
            'storage' => storage_path(),
            'bootstrap-cache' => base_path('bootstrap/cache'),
        ];

        $checks = [];

        foreach ($paths as $key => $path) {
            $writable = File::isWritable($path);

            $checks[] = [
                'key' => 'writable-'.$key,
                'label' => 'Writable: '.str_replace(base_path(), '', $path),
                'status' => $writable ? 'ok' : 'error',
                'value' => $writable ? 'writable' : 'read-only',
                'message' => $writable ? 'The path is writable.' : 'Make the path writable by the web server.',
                'required' => true,
            ];
        }

        $envPath = base_path('.env');
        $envWritable = File::exists($envPath) ? File::isWritable($envPath) : File::isWritable(base_path());

        $checks[] = [
            'key' => 'writable-env',
            'label' => 'Writable: .env',
            'status' => $envWritable ? 'ok' : 'error',
            'value' => $envWritable ? 'writable' : 'read-only',
            'message' => $envWritable
                ? 'The installer can write the environment file.'
                : 'Make .env writable by the web server.',
            'required' => true,
        ];

        return $checks;
    }

    /**
     * @return array<int, array{key: string, label: string, status: string, value: string, message: string, required: bool}>
     */
    private function phpLimits(): array
    {
        $checks = [];

        $memory = $this->toBytes((string) ini_get('memory_limit'));
        $memoryOk = $memory === -1 || $memory >= 128 * 1024 * 1024;

        $checks[] = [
            'key' => 'memory-limit',
            'label' => 'PHP memory limit',
            'status' => $memoryOk ? 'ok' : 'warning',
            'value' => (string) ini_get('memory_limit'),
            'message' => $memoryOk ? 'Enough memory for the installer.' : '128M or more is recommended.',
            'required' => false,
        ];

        $maxExecution = (int) ini_get('max_execution_time');
        $executionOk = $maxExecution === 0 || $maxExecution >= 30;

        $checks[] = [
            'key' => 'max-execution-time',
            'label' => 'PHP max execution time',
            'status' => $executionOk ? 'ok' : 'warning',
            'value' => $maxExecution === 0 ? 'unlimited' : $maxExecution.'s',
            'message' => $executionOk ? 'Enough time to run migrations.' : '30 seconds or more is recommended.',
            'required' => false,
        ];

        $upload = $this->toBytes((string) ini_get('upload_max_filesize'));
        $uploadOk = $upload === -1 || $upload >= 8 * 1024 * 1024;

        $checks[] = [
            'key' => 'upload-max-filesize',
            'label' => 'PHP upload limit',
            'status' => $uploadOk ? 'ok' : 'warning',
            'value' => (string) ini_get('upload_max_filesize'),
            'message' => $uploadOk ? 'Enough room for a logo and favicon.' : '8M or more is recommended.',
            'required' => false,
        ];

        return $checks;
    }

    private function toBytes(string $value): int
    {
        $value = trim($value);

        if ($value === '-1') {
            return -1;
        }

        $unit = strtolower(substr($value, -1));
        $number = (int) $value;

        return match ($unit) {
            'g' => $number * 1024 * 1024 * 1024,
            'm' => $number * 1024 * 1024,
            'k' => $number * 1024,
            default => $number,
        };
    }
}

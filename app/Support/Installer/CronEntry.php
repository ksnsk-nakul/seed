<?php

namespace App\Support\Installer;

final class CronEntry
{
    /**
     * The cron line that keeps the Laravel scheduler running.
     */
    public static function forApplication(): string
    {
        return sprintf(
            '* * * * * cd %s && php artisan schedule:run >> /dev/null 2>&1 %s',
            escapeshellarg(base_path()),
            self::marker(),
        );
    }

    /**
     * Marker used to detect an existing entry for this application.
     */
    public static function marker(): string
    {
        return '# seed-scheduler';
    }
}

<?php

namespace App\Console\Commands;

use App\Support\Installer\CronEntry;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Process;
use RuntimeException;

class CronCommand extends Command
{
    protected $signature = 'app:cron
                            {--install : Add the scheduler entry to the current crontab}
                            {--remove : Remove the scheduler entry from the current crontab}';

    protected $description = 'Show, install, or remove the Laravel scheduler cron entry';

    public function handle(): int
    {
        $entry = CronEntry::forApplication();

        if ($this->option('remove')) {
            $this->writeCrontab($this->withoutEntry($this->currentCrontab()));
            $this->components->info('Scheduler cron entry removed.');

            return self::SUCCESS;
        }

        if ($this->option('install')) {
            $this->writeCrontab($this->withEntry($this->currentCrontab()));
            $this->components->info('Scheduler cron entry installed.');

            return self::SUCCESS;
        }

        $this->line($entry);
        $this->newLine();
        $this->components->info('Add this line to the crontab, or run php artisan app:cron --install.');

        return self::SUCCESS;
    }

    private function currentCrontab(): string
    {
        $result = Process::run('crontab -l');

        return $result->successful() ? $result->output() : '';
    }

    private function withEntry(string $crontab): string
    {
        return trim($this->withoutEntry($crontab).PHP_EOL.CronEntry::forApplication()).PHP_EOL;
    }

    private function withoutEntry(string $crontab): string
    {
        $lines = preg_split('/\R/', $crontab) ?: [];

        return trim(implode(PHP_EOL, array_filter(
            $lines,
            static fn (string $line): bool => ! str_contains($line, CronEntry::marker()),
        )));
    }

    private function writeCrontab(string $contents): void
    {
        $result = Process::input($contents)->run('crontab -');

        if ($result->failed()) {
            throw new RuntimeException('Unable to update the crontab: '.$result->errorOutput());
        }
    }
}

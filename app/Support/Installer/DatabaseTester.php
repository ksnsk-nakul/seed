<?php

namespace App\Support\Installer;

use Illuminate\Support\Facades\DB;
use PDO;
use Throwable;

final class DatabaseTester
{
    /**
     * Attempt a connection and report the server type and version.
     *
     * @param  array<string, mixed>  $input
     * @return array{
     *     ok: bool,
     *     status: string,
     *     driver: string,
     *     type: string,
     *     version: string,
     *     message: string,
     *     warnings: array<int, string>,
     *     existing_tables: int
     * }
     */
    public function test(array $input): array
    {
        $connection = (string) ($input['connection'] ?? 'sqlite');
        $name = 'installer_probe';

        try {
            config(['database.connections.'.$name => DatabaseConfig::make($input)]);

            DB::purge($name);

            $pdo = DB::connection($name)->getPdo();
            $version = (string) $pdo->getAttribute(PDO::ATTR_SERVER_VERSION);
            $tables = $this->tableCount($pdo, $connection);
            $assessment = $this->assess($connection, $version);

            $warnings = $assessment['warnings'];

            if ($tables > 0) {
                $warnings[] = sprintf(
                    'The database already contains %d table(s). Migrations will run against existing data.',
                    $tables,
                );
            }

            return [
                'ok' => $assessment['status'] !== 'error',
                'status' => $assessment['status'],
                'driver' => $connection,
                'type' => $assessment['type'],
                'version' => $version,
                'message' => $assessment['message'],
                'warnings' => $warnings,
                'existing_tables' => $tables,
            ];
        } catch (Throwable $exception) {
            return [
                'ok' => false,
                'status' => 'error',
                'driver' => $connection,
                'type' => 'Unknown',
                'version' => '',
                'message' => 'Could not connect to the database: '.$exception->getMessage(),
                'warnings' => [],
                'existing_tables' => 0,
            ];
        } finally {
            DB::purge($name);
        }
    }

    /**
     * @return array{status: string, type: string, message: string, warnings: array<int, string>}
     */
    private function assess(string $connection, string $version): array
    {
        $lower = strtolower($version);
        $isMariaDb = $connection === 'mariadb' || str_contains($lower, 'mariadb');

        if ($connection === 'mysql' && $isMariaDb) {
            return [
                'status' => 'warning',
                'type' => 'MariaDB',
                'message' => 'The server reports MariaDB. Select MariaDB as the connection type.',
                'warnings' => ['The selected driver is MySQL but the server is MariaDB.'],
            ];
        }

        $number = $this->normalizeVersion($version);

        [$label, $minimum, $recommended] = match (true) {
            $isMariaDb => ['MariaDB', '10.6.0', '11.4.0'],
            $connection === 'mysql' => ['MySQL', '8.0.0', '8.4.0'],
            $connection === 'pgsql' => ['PostgreSQL', '13.0.0', '16.0.0'],
            $connection === 'sqlite' => ['SQLite', '3.35.0', '3.40.0'],
            $connection === 'sqlsrv' => ['SQL Server', '15.0.0', '16.0.0'],
            default => ['Database', '0.0.0', '0.0.0'],
        };

        $type = $number === '' ? $label : $label.' '.$number;

        if ($number === '') {
            return [
                'status' => 'warning',
                'type' => $type,
                'message' => $label.' was detected but its version could not be read.',
                'warnings' => ['The database version could not be determined.'],
            ];
        }

        if (version_compare($number, $minimum, '<')) {
            return [
                'status' => 'error',
                'type' => $type,
                'message' => sprintf('%s %s is not supported. %s %s or newer is required.', $label, $number, $label, $minimum),
                'warnings' => [],
            ];
        }

        if (version_compare($number, $recommended, '<')) {
            return [
                'status' => 'warning',
                'type' => $type,
                'message' => sprintf('%s %s is supported. %s %s or newer is recommended.', $label, $number, $label, $recommended),
                'warnings' => [sprintf('Upgrade to %s %s for the recommended setup.', $label, $recommended)],
            ];
        }

        return [
            'status' => 'ok',
            'type' => $type,
            'message' => sprintf('%s %s detected and supported.', $label, $number),
            'warnings' => [],
        ];
    }

    private function normalizeVersion(string $version): string
    {
        if (preg_match('/(\d+\.\d+(?:\.\d+)?)/', $version, $matches) !== 1) {
            return '';
        }

        return $matches[1];
    }

    private function tableCount(PDO $pdo, string $connection): int
    {
        $sql = match ($connection) {
            'sqlite' => "SELECT COUNT(*) FROM sqlite_master WHERE type = 'table' AND name NOT LIKE 'sqlite_%'",
            'pgsql' => "SELECT COUNT(*) FROM pg_tables WHERE schemaname = 'public'",
            'sqlsrv' => 'SELECT COUNT(*) FROM sys.tables',
            default => null,
        };

        if ($sql === null) {
            $statement = $pdo->query('SHOW TABLES');

            return $statement === false ? 0 : count($statement->fetchAll(PDO::FETCH_COLUMN));
        }

        $statement = $pdo->query($sql);

        return $statement === false ? 0 : (int) $statement->fetchColumn();
    }
}

<?php

namespace Digbly\Core\Installer;

use Illuminate\Support\Facades\DB;
use RuntimeException;
use Throwable;

/**
 * Validates the database connection entered in the installer, applies it to
 * the running application and persists it to the environment file.
 */
class DatabaseConfigurator
{
    /**
     * Supported database drivers, in the order offered by the installer.
     *
     * @var list<string>
     */
    public const DRIVERS = ['mysql', 'mariadb', 'pgsql', 'sqlsrv', 'sqlite'];

    /**
     * Whether the current application database configuration can be reached.
     */
    public function configured(): bool
    {
        try {
            DB::connection()->getPdo();

            return true;
        } catch (Throwable) {
            return false;
        }
    }

    /**
     * Build the Laravel connection definition from installer input.
     *
     * @param  array<string, mixed>  $input
     * @return array{connection: string, config: array<string, mixed>}
     */
    public function fromInput(array $input): array
    {
        $driver = (string) ($input['db_connection'] ?? '');

        if (! in_array($driver, self::DRIVERS, true)) {
            throw new RuntimeException('Unsupported database driver.');
        }

        if ($driver === 'sqlite') {
            $database = $this->sqlitePath((string) ($input['db_database'] ?? ''));

            return [
                'connection' => 'sqlite',
                'config' => [
                    'driver' => 'sqlite',
                    'database' => $database,
                    'prefix' => '',
                    'prefix_indexes' => null,
                    'foreign_key_constraints' => true,
                    'busy_timeout' => null,
                    'journal_mode' => null,
                    'synchronous' => null,
                    'transaction_mode' => 'DEFERRED',
                    'pragmas' => [],
                ],
            ];
        }

        $portDefaults = [
            'mysql' => '3306',
            'mariadb' => '3306',
            'pgsql' => '5432',
            'sqlsrv' => '1433',
        ];

        $port = $input['db_port'] ?? null;
        $port = is_scalar($port) && (string) $port !== '' ? (string) $port : ($portDefaults[$driver] ?? '');

        $config = [
            'driver' => $driver,
            'host' => (string) ($input['db_host'] ?? '127.0.0.1'),
            'port' => $port,
            'database' => (string) ($input['db_database'] ?? ''),
            'username' => (string) ($input['db_username'] ?? ''),
            'password' => (string) ($input['db_password'] ?? ''),
            'charset' => 'utf8mb4',
            'collation' => 'utf8mb4_unicode_ci',
            'prefix' => '',
            'prefix_indexes' => true,
        ];

        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            $config += [
                'strict' => true,
                'engine' => null,
                'options' => [],
            ];
        } elseif ($driver === 'pgsql') {
            $config['charset'] = 'utf8';
            unset($config['collation']);
            $config += [
                'search_path' => 'public',
                'sslmode' => 'prefer',
            ];
        } elseif ($driver === 'sqlsrv') {
            $config['charset'] = 'utf8';
            unset($config['collation']);
        }

        return ['connection' => $driver, 'config' => $config];
    }

    /**
     * Open a temporary connection to confirm the entered database exists and
     * the credentials work. Throws when the connection fails.
     *
     * @param  array<string, mixed>  $config
     */
    public function probe(array $config): void
    {
        $connection = 'installer_probe';

        if (($config['driver'] ?? null) === 'sqlite') {
            $this->prepareSqliteFile((string) $config['database']);
        }

        config(['database.connections.'.$connection => $config]);
        DB::purge($connection);

        try {
            DB::connection($connection)->getPdo();
        } finally {
            DB::purge($connection);
        }
    }

    /**
     * Apply the validated connection to the current request and persist it.
     *
     * @param  array<string, mixed>  $config
     */
    public function apply(string $connection, array $config, EnvFile $env): void
    {
        config([
            'database.default' => $connection,
            'database.connections.'.$connection => $config,
        ]);

        DB::purge($connection);

        $values = [
            'DB_CONNECTION' => $connection,
            'DB_URL' => '',
        ];

        if (($config['driver'] ?? null) === 'sqlite') {
            $values['DB_DATABASE'] = (string) $config['database'];
        } else {
            $values += [
                'DB_HOST' => (string) $config['host'],
                'DB_PORT' => (string) $config['port'],
                'DB_DATABASE' => (string) $config['database'],
                'DB_USERNAME' => (string) $config['username'],
                'DB_PASSWORD' => (string) $config['password'],
                'DB_SOCKET' => '',
            ];
        }

        $env->set($values);
    }

    protected function sqlitePath(string $path): string
    {
        $path = trim($path);

        if ($path === '') {
            throw new RuntimeException('The SQLite database path is required.');
        }

        if ($path === ':memory:') {
            throw new RuntimeException('The SQLite database must be stored in a file.');
        }

        if (str_starts_with($path, '/') || preg_match('/^[A-Za-z]:[\\\\\\/]/', $path) === 1) {
            return $path;
        }

        return base_path($path);
    }

    protected function prepareSqliteFile(string $path): void
    {
        $directory = dirname($path);

        if (! is_dir($directory)) {
            throw new RuntimeException("The SQLite directory [{$directory}] does not exist.");
        }

        if (! is_file($path) && ! @touch($path)) {
            throw new RuntimeException("Unable to create the SQLite database file [{$path}].");
        }
    }
}

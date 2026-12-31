<?php

namespace Digbly\Core\Installer;

use Illuminate\Support\Facades\Schema;
use RuntimeException;
use Throwable;

/**
 * Determines whether the application has been installed and maintains the
 * installation lock file.
 */
class Installation
{
    public function __construct(
        protected DatabaseConfigurator $database,
    ) {}

    /**
     * An installation is complete when the lock file exists. Applications that
     * were already set up before the installer existed are recognised by their
     * super administrator and marked installed on the first request.
     */
    public function isInstalled(): bool
    {
        if ($this->hasLock()) {
            return true;
        }

        if (! $this->hasExistingAdministrator()) {
            return false;
        }

        try {
            $this->markInstalled();
        } catch (Throwable) {
            // Recognising the existing installation is still valid even when
            // the lock file cannot be written.
        }

        return true;
    }

    public function hasLock(): bool
    {
        return is_file($this->lockPath());
    }

    public function databaseConfigured(): bool
    {
        return $this->database->configured();
    }

    public function lockPath(): string
    {
        $path = config('installer.lock_file');

        return is_string($path) && $path !== '' ? $path : storage_path('framework/installer.lock');
    }

    public function markInstalled(): void
    {
        $path = $this->lockPath();

        if (! is_dir(dirname($path)) && ! @mkdir(dirname($path), 0755, true) && ! is_dir(dirname($path))) {
            throw new RuntimeException('Unable to create the installer lock directory.');
        }

        $contents = json_encode(['installed_at' => gmdate('c')], JSON_PRETTY_PRINT).PHP_EOL;

        if (file_put_contents($path, $contents, LOCK_EX) === false) {
            throw new RuntimeException('Unable to write the installer lock file.');
        }
    }

    public function unmarkInstalled(): void
    {
        if (is_file($this->lockPath())) {
            @unlink($this->lockPath());
        }
    }

    protected function hasExistingAdministrator(): bool
    {
        try {
            $model = config('auth.providers.users.model');

            if (! is_string($model) || ! class_exists($model)) {
                return false;
            }

            $instance = new $model;
            $table = $instance->getTable();

            if (! Schema::hasTable($table)
                || ! Schema::hasColumn($table, 'is_super_admin')) {
                return false;
            }

            return $model::query()->where('is_super_admin', true)->exists();
        } catch (Throwable) {
            return false;
        }
    }
}

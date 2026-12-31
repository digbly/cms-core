<?php

namespace Digbly\Core\Installer;

use Digbly\Core\Models\Permission;
use Digbly\Core\Support\PermissionRegistry;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\PermissionRegistrar;
use Throwable;

/**
 * Runs the installation: optionally configures the database, migrates the
 * schema, creates the administrator account and writes the installation lock.
 */
class Installer
{
    public function __construct(
        protected DatabaseConfigurator $database,
        protected Installation $installation,
        protected EnvFile $env,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function install(array $data, bool $configureDatabase): void
    {
        if ($configureDatabase) {
            try {
                $definition = $this->database->fromInput($data);
                $this->database->probe($definition['config']);
            } catch (Throwable $e) {
                throw ValidationException::withMessages([
                    'db_connection' => __('installer::installer.errors.connection', ['message' => $e->getMessage()]),
                ]);
            }

            try {
                $this->env->ensureAppKey();
                $this->database->apply($definition['connection'], $definition['config'], $this->env);
            } catch (Throwable $e) {
                throw ValidationException::withMessages([
                    'db_connection' => __('installer::installer.errors.environment', ['message' => $e->getMessage()]),
                ]);
            }
        } else {
            try {
                $this->env->ensureAppKey();
            } catch (Throwable $e) {
                throw ValidationException::withMessages([
                    'installation' => __('installer::installer.errors.environment', ['message' => $e->getMessage()]),
                ]);
            }
        }

        $this->migrate();
        $this->generatePermissions();
        $user = $this->createAdministrator($data);
        $this->installation->markInstalled();

        do_action(
            'install.completed',
            $user,
            Arr::except($data, ['password', 'password_confirmation', 'db_password']),
        );
    }

    protected function migrate(): void
    {
        $this->extendExecutionTime();

        try {
            $exitCode = Artisan::call('migrate', [
                '--force' => true,
                '--no-interaction' => true,
            ]);
        } catch (Throwable $e) {
            throw ValidationException::withMessages([
                'database' => __('installer::installer.errors.migration', ['message' => $e->getMessage()]),
            ]);
        }

        if ($exitCode !== 0) {
            $output = trim(Artisan::output());

            throw ValidationException::withMessages([
                'database' => __('installer::installer.errors.migration', [
                    'message' => $output !== '' ? $output : 'The migration command failed.',
                ]),
            ]);
        }
    }

    /**
     * Installations can include many migrations. Lift the PHP execution limit
     * for this request and keep processing if the browser disconnects, so the
     * installation can finish before the page is reloaded. Server or proxy
     * timeouts still apply and can be avoided by running `migrate` beforehand.
     */
    protected function extendExecutionTime(): void
    {
        if (function_exists('set_time_limit')) {
            $limit = config('installer.migration_time_limit', 0);
            $limit = is_numeric($limit) ? max(0, (int) $limit) : 0;
            @set_time_limit($limit);
        }

        if (function_exists('ignore_user_abort')) {
            @ignore_user_abort(true);
        }
    }

    protected function generatePermissions(): void
    {
        try {
            app(PermissionRegistrar::class)->forgetCachedPermissions();

            $guard = (string) config('auth.defaults.guard', 'api');

            foreach (app(PermissionRegistry::class)->all() as $permission) {
                Permission::query()->firstOrCreate([
                    'name' => $permission,
                    'guard_name' => $guard,
                ]);
            }
        } catch (Throwable $e) {
            throw ValidationException::withMessages([
                'installation' => __('installer::installer.errors.permissions', ['message' => $e->getMessage()]),
            ]);
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function createAdministrator(array $data): object
    {
        $model = config('auth.providers.users.model');

        if (! is_string($model) || ! class_exists($model)) {
            throw ValidationException::withMessages([
                'installation' => __('installer::installer.errors.userModel'),
            ]);
        }

        $query = method_exists($model, 'withTrashed') ? $model::withTrashed() : $model::query();

        if ($query->where('email', $data['email'])->exists()) {
            throw ValidationException::withMessages([
                'email' => __('installer::installer.errors.emailTaken'),
            ]);
        }

        try {
            $user = new $model;

            $user->forceFill([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => Hash::make((string) $data['password']),
                'is_super_admin' => true,
                'email_verified_at' => now(),
            ])->save();

            return $user;
        } catch (Throwable $e) {
            throw ValidationException::withMessages([
                'installation' => __('installer::installer.errors.admin', ['message' => $e->getMessage()]),
            ]);
        }
    }
}

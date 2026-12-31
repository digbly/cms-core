<?php

namespace Digbly\Core\Installer\Http\Controllers\Web;

use Digbly\Core\Http\Controllers\Controller;
use Digbly\Core\Installer\DatabaseConfigurator;
use Digbly\Core\Installer\Http\Requests\InstallRequest;
use Digbly\Core\Installer\Installation;
use Digbly\Core\Installer\Installer;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;
use Throwable;

class InstallerController extends Controller
{
    public function show(Installation $installation): View
    {
        $configured = $installation->databaseConfigured();
        $driver = $this->defaultDriver();
        $connection = (array) config('database.connections.'.$driver, []);

        return view('installer::install', [
            'title' => __('installer::installer.title'),
            'databaseConfigured' => $configured,
            'drivers' => collect(DatabaseConfigurator::DRIVERS)
                ->mapWithKeys(fn (string $value): array => [
                    $value => __('installer::installer.drivers.'.$value),
                ])
                ->all(),
            'defaults' => [
                'db_connection' => $driver,
                'db_host' => (string) ($connection['host'] ?? '127.0.0.1'),
                'db_port' => (string) ($connection['port'] ?? ''),
                'db_database' => (string) ($connection['database'] ?? ''),
                'db_username' => (string) ($connection['username'] ?? ''),
            ],
        ]);
    }

    public function store(InstallRequest $request, Installer $installer): RedirectResponse
    {
        try {
            $installer->install(
                $request->validated(),
                ! $request->databaseConfigured(),
            );
        } catch (ValidationException $e) {
            return redirect()
                ->route('install')
                ->withInput($request->except(['password', 'password_confirmation', 'db_password', '_token']))
                ->withErrors($e->errors());
        } catch (Throwable $e) {
            report($e);

            return redirect()
                ->route('install')
                ->withInput($request->except(['password', 'password_confirmation', 'db_password', '_token']))
                ->with('error', __('installer::installer.errors.generic'));
        }

        return redirect()
            ->route('login')
            ->with('success', __('installer::installer.success'));
    }

    protected function defaultDriver(): string
    {
        $driver = (string) config('database.default', 'mysql');

        if (in_array($driver, DatabaseConfigurator::DRIVERS, true)) {
            return $driver;
        }

        return 'mysql';
    }
}

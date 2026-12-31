<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Installer
    |--------------------------------------------------------------------------
    |
    | When the application has not been installed yet, every request is sent to
    | the installer page. The lock file records a completed installation and
    | the environment file receives the database connection entered there.
    |
    */

    'enabled' => (bool) env('INSTALLER_ENABLED', true),

    'path' => env('INSTALLER_PATH', 'install'),

    'lock_file' => env('INSTALLER_LOCK_FILE', storage_path('framework/installer.lock')),

    'env_file' => env('INSTALLER_ENV_FILE', base_path('.env')),

    // Seconds allowed for the installation request (0 = no PHP time limit).
    // Web server or proxy timeouts can still be shorter; see README.
    'migration_time_limit' => (int) env('INSTALLER_MIGRATION_TIME_LIMIT', 0),
];

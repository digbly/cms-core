# digbly/core

Core of Digbly CMS: module loader, registries, facades, shared models, core migrations and config.

## License

`digbly/core` is licensed under the [Common Public Attribution License 1.0](LICENSE) (CPAL-1.0).
Section 14 requires the attribution of Exhibit B to stay visible in the user interface, also in larger works.
Section 15 treats use over a network as distribution, so modifications must be published as source code.
The attribution is rendered by the `<x-ui.powered-by />` component.

## Installation

`CoreServiceProvider` is auto-discovered, so it is registered before the application providers.

The package also disables discovery of `nwidart/laravel-modules`. Register the module loader that
replaces it yourself, because its position decides when modules boot:

```php
// bootstrap/providers.php
return [
    // Application providers...
    Digbly\Core\Modules\ModulesServiceProvider::class,
];
```

## Configuration

The package config (`modules`, `permission`, `media-library`, `translatable`, `translation-loader`, `locales`)
is applied automatically. To override one, publish it and edit the copy in the application:

```bash
php artisan vendor:publish --tag=core-config
```

A published file replaces the package file completely.

## Requirements on the host application

- The user model is read from `auth.providers.users.model`.
- Controllers in the application and in modules may extend `Digbly\Core\Http\Controllers\Controller`.

## Standalone server

The admin, auth and blog features run without a host application, on Orchestra Testbench with an SQLite
database:

```bash
composer install
composer build         # publish admin assets, recreate the database and seed it
composer serve         # http://127.0.0.1:8000/admin
```

To use another port, copy `workbench/.env.example` to `workbench/.env` and change `SERVER_PORT`.

Sign in with `test@example.com` / `password`. `composer build` deletes all data. Run it again after
`composer install` reinstalls Testbench, or after rebuilding the admin assets with `pnpm run build`.

## Development

```bash
composer install
composer test          # PHPUnit with Orchestra Testbench, SQLite in memory
composer lint          # fix code style with Pint
composer lint:test     # check code style without changing files
```

CI runs the style check once and the tests on PHP 8.2, 8.3 and 8.4.

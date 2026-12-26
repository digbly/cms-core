# digbly/core

Core of Digbly CMS: module loader, registries, facades, shared models, core migrations and config.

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

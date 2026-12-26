# digbly/core

Core of Digbly CMS: module loader, registries, facades, shared models, core migrations and config.

## Installation

Register the provider **before** any provider that uses the registries, together with the module loader:

```php
// bootstrap/providers.php
return [
    Digbly\Core\Providers\CoreServiceProvider::class,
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

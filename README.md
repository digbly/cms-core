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

The package config (`admin`, `modules`, `permission`, `media-library`, `translatable`, `translation-loader`, `locales`,
`installer`) is applied automatically. To override one, publish it and edit the copy in the application:

```bash
php artisan vendor:publish --tag=core-config
```

A published file replaces the package file completely.

### Demo admin

Set `ADMIN_DEMO_EMAIL=demo@example.com` (or publish `config/admin.php` and set `'demo_email'`) to make
only that administrator account read-only while other administrators keep normal access. Admin pages
stay viewable, while every create, update, delete and upload request under the admin prefix is refused
with a `403` response for the demo account. Switching the admin interface language remains allowed.

## Requirements on the host application

- The user model is read from `auth.providers.users.model`.
- Controllers in the application and in modules may extend `Digbly\Core\Http\Controllers\Controller`.

## Installer

While the installer lock file (`storage/framework/installer.lock` by default) does not exist, every
request redirects to `/install`. Applications that already have a super administrator are detected as
installed and locked automatically on the first request.

The installer page shows the database connection fields only when the current database connection
cannot be reached. Submitting the form validates the connection, saves the `DB_*` keys to `.env`,
runs the migrations, generates the registered permissions and creates a super administrator. Once it
succeeds, the installer redirects to the login page and `/install` is no longer accessible.

To change the route, lock file, environment file or disable the redirect, publish `config/installer.php`
and set `INSTALLER_ENABLED`, `INSTALLER_PATH`, `INSTALLER_LOCK_FILE`, `INSTALLER_ENV_FILE` and
`INSTALLER_MIGRATION_TIME_LIMIT`. The installer generates an `APP_KEY` and writes `.env` when they are
missing, and clears a cached configuration file after changing the environment.

Migrations run inside the installation request with the PHP time limit lifted by default
(`INSTALLER_MIGRATION_TIME_LIMIT=0`). If the application has many migrations and the web server or
proxy has a short timeout, run `php artisan migrate --force` beforehand or raise that timeout; the
installer then only creates the administrator and writes the lock file.

## Installing modules

`module:install` puts a module into `modules/`. It needs a `module.json` at its root.

```bash
php artisan module:install https://github.com/digbly/ecommerce-module
php artisan module:install digbly/ecommerce:dev-main               # Composer package, with an optional version
php artisan module:install https://github.com/digbly/ecommerce-module --ref=v1.0.0   # tag, branch or commit
php artisan module:install git@github.com:acme/private-module.git
php artisan module:install https://example.com/module.zip         # or a local zip file
php artisan module:install ../modules/ecommerce                   # copy, without vendor and node_modules
php artisan module:install ../modules/ecommerce --link            # symlink, for development
```

The installed copy has no `.git` directory and no `require-dev` in its `composer.json`. A linked
directory is left unchanged.

Add `--enable` and `--migrate` to finish in one step, or `--force` to replace an installed module.
Composer runs afterwards (`--no-composer` skips it), which needs `modules/*/composer.json` in the
application's `extra.merge-plugin.include`. A module runs PHP code, so only install sources you trust.

## Hooks

Modules customise the core with WordPress-like actions and filters, through the helpers
(`add_action`, `do_action`, `add_filter`, `apply_filters`, `remove_*`, `has_*`), the
`Digbly\Core\Facades\Hook` facade or the `@do_action` Blade directive. Register them in a service
provider's `boot()` method.

```php
add_filter('page.rules', fn (array $rules, ?Page $page) => $rules + ['subtitle' => ['nullable', 'string']]);

add_action('page.updated', function (Page $page, array $data): void {
    // Store $data['subtitle'].
});

add_action('admin.pages.form', function (?array $page): void {
    echo view('mymodule::subtitle-field', ['page' => $page]);
});
```

Lower priorities run first (default `10`). Callbacks receive every argument, and a filter callback must
return the value. Exceptions are not caught. What a callback echoes in a view hook is printed as is, so
escape user data yourself.

### Data hooks

| Hook | Type | Arguments |
|------|------|-----------|
| `page.rules`, `post.rules`, `category.rules`, `user.rules` | filter | `$rules`, model or `null` |
| `page.data`, `post.data`, `category.data`, `user.data` | filter | `$data`, model or `null` |
| `page.query`, `post.query`, `category.query`, `comment.query`, `user.query`, `media.query` | filter | `$query`, `$filters` |
| `page.created`, `page.updated`, `post.created`, `post.updated`, `category.created`, `category.updated`, `user.created`, `user.updated` | action | model, `$data` |
| `page.deleted`, `post.deleted`, `category.deleted`, `comment.updated`, `comment.deleted`, `user.deleted`, `user.restored` | action | model |
| `media.uploaded`, `media.updated`, `media.deleted` | action | `MediaItem` |
| `menu.created`, `menu.deleted` | action | `Menu` |
| `menu.updated` | action | `Menu`, `$items` |
| `menu.items` | filter | `$items`, `Menu` |
| `menu.boxes` | filter | `$boxes` |
| `menu.box_items` | filter | `$results`, `$box`, `$search` |
| `settings.rules`, `settings.data` | filter | `$rules` or `$data` |
| `settings.saved` | action | `$data` |
| `auth.register.rules`, `auth.profile.rules` | filter | `$rules`, request |
| `auth.register.data` | filter | `$data` |
| `auth.profile.data` | filter | `$data`, `User` |
| `auth.registered`, `auth.profile.updated` | action | `User`, `$data` |
| `auth.login`, `auth.logout` | action | `User` |
| `install.completed` | action | `User`, `$data` (without password fields) |

A rule added through a `*.rules` filter is required for its field to reach `$data`.

Translated page fields are nested by locale, in the rules and in `$data`: `translations.{locale}.title`,
`slug`, `content` and `description`.

Actions for pages, categories, comments, users, menus, `post.created` and `auth.registered` run inside
the database transaction, so an exception rolls the database change back. `post.updated`,
`post.deleted`, `media.*`, `settings.saved`, `auth.login`, `auth.logout` and `auth.profile.updated` run
after the change is stored, because deleted files cannot be restored or the change is already final.

### View hooks

| Hook | Arguments |
|------|-----------|
| `admin.head`, `admin.footer`, `admin.content.before`, `admin.content.after` | |
| `admin.sidebar.before`, `admin.sidebar.after` (rendered twice: desktop and mobile) | |
| `admin.pages.form`, `admin.pages.form.sidebar` | page array or `null` |
| `admin.posts.form`, `admin.posts.form.sidebar` | post array or `null` |
| `admin.categories.form`, `admin.users.form` | record array or `null` |
| `admin.settings.general.form`, `admin.settings.social.form` | `$settings` |
| `auth.head`, `auth.footer`, `auth.login.form`, `auth.register.form` | |
| `auth.profile.form` | `$profile` |
| `installer.head`, `installer.footer`, `installer.form` | |

The `admin.menu` filter receives the sidebar tree before the permission check.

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

## Releasing

`github:release` publishes a GitHub release with the [GitHub CLI](https://cli.github.com) (`gh auth login`).

```bash
php artisan github:release                  # the application
php artisan github:release Blog             # a module that has its own repository
php artisan github:release --ver=2.0.0      # instead of the next patch version
php artisan github:release --no-changelog   # leave CHANGELOG.md alone
php artisan github:release --dry-run        # preview from the local commits and tags
```

The notes are the commit subjects since the last version tag. They are added to `CHANGELOG.md`, which
is committed and pushed before the release is created. A section already written for that version is
used instead. To release this package, run `vendor/bin/testbench github:release`.

## Development

```bash
composer install
composer test          # PHPUnit with Orchestra Testbench, SQLite in memory
composer lint          # fix code style with Pint
composer lint:test     # check code style without changing files
```

CI runs the style check once and the tests on PHP 8.2, 8.3 and 8.4.

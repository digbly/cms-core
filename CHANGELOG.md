# Changelog

All notable changes to `digbly/core` are documented in this file. The project follows
[Semantic Versioning](https://semver.org/).

## [1.2.1] - 2026-12-31

- Add read-only demo mode for a configurable admin account
- Fire `install.completed` action after successful installation
- Add configurable time limit for installer migrations and clear config cache after env writes
- Add web installer for first-time application setup

## [1.2.0] - 2026-12-28

- Install modules from Composer packages without VCS or dev dependencies
- Add module:install command for git, zip and local sources

## [1.1.2] - 2026-12-27

- Return saved ids so builder saves stay in place
- Fix localized content for widgets and page blocks
- Add per-language editing for homepage blocks and widgets

## [1.1.1] - 2026-12-27

- Limit admin forms to default locale in single-language mode
- Add admin interface language switcher

## [1.1.0] - 2026-12-27

- Add github:release command to publish GitHub releases
- Replace menu builder move buttons with drag-based reordering
- Add shared slug auto-generation for admin forms
- Add per-locale translation tabs to the admin page form
- Narrow page and post form sidebars on lg screens
- Add admin language management and translation editor
- refactor: Replace @doHook directives with @do_action for consistency across Blade templates
- refactor: Replace @action directives with @doHook for consistency in Blade templates
- feat: Implement hooks system for actions and filters
- feat: implement chunked file upload for media library
- feat: add media button to CKEditor and improve sidebar collapse functionality
- Enhance sidebar behavior and styling for collapsed state in admin layout
- Add template selection to page form and update translations
- Add general and social settings pages; update routes and controller methods
- Refactor branding and update translations for Digbly
- Add create and edit page functionality with form views; update routes and permissions
- Update .gitignore and adjust blog navigation labels; modify priority settings in service providers and dashboard test

## [1.0.0] - 2026-12-26

First stable release.

### Added

- Module loader built on `nwidart/laravel-modules` with a database-backed activator.
- Registries and facades for admin and site menus, widgets, sidebars, page templates, page blocks,
  theme settings, the customizer, settings, sitemaps and admin translations.
- Admin panel: dashboard, settings, users, media library, pages, menus, widgets, customizer and
  sitemap.
- Authentication: login, registration, password reset, email verification, profile, social login and
  Passport.
- Blog: posts, categories and comments.
- Role and permission management, content translation and activity logging.
- `make:user`, `permission:generate` and module commands.
- Prebuilt admin assets, published with the `core-assets` tag.
- Standalone server on Orchestra Testbench.
- "Powered by Digbly CMS" attribution on the admin, authentication and OAuth consent pages.

### Changed

- The package is licensed under CPAL-1.0 instead of MIT.

[1.2.1]: https://github.com/digbly/cms-core/releases/tag/v1.2.1
[1.2.0]: https://github.com/digbly/cms-core/releases/tag/v1.2.0
[1.1.2]: https://github.com/digbly/cms-core/releases/tag/v1.1.2
[1.1.1]: https://github.com/digbly/cms-core/releases/tag/v1.1.1
[1.1.0]: https://github.com/digbly/cms-core/releases/tag/v1.1.0
[1.0.0]: https://github.com/digbly/cms-core/releases/tag/v1.0.0

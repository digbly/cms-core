# Changelog

All notable changes to `digbly/core` are documented in this file. The project follows
[Semantic Versioning](https://semver.org/).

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

[1.0.0]: https://github.com/digbly/cms-core/releases/tag/v1.0.0

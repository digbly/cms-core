<?php

use Digbly\Core\Contracts\Hook as HookContract;
use Digbly\Core\Contracts\Setting as SettingContract;
use Digbly\Core\Contracts\ThemeSetting as ThemeSettingContract;

if (! function_exists('trans_or')) {
    /**
     * Translate a key and fall back to a literal when no translation exists.
     */
    function trans_or(string $key, string $fallback = ''): string
    {
        $line = __($key);

        return is_string($line) && $line !== $key ? $line : $fallback;
    }
}

if (! function_exists('is_json')) {
    function is_json(mixed $value): bool
    {
        if (! is_string($value) || $value === '') {
            return false;
        }

        try {
            json_decode($value, true, 512, JSON_THROW_ON_ERROR);

            return true;
        } catch (Throwable) {
            return false;
        }
    }
}

if (! function_exists('theme_setting')) {
    /**
     * Get a theme setting value, or the theme setting repository when called
     * without arguments.
     */
    function theme_setting(?string $key = null, mixed $default = null): mixed
    {
        if (func_num_args() > 0) {
            return app(ThemeSettingContract::class)->get($key, $default);
        }

        return app(ThemeSettingContract::class);
    }
}

if (! function_exists('admin_url')) {
    function admin_url(?string $uri = null): string
    {
        $segments = array_filter(
            [config('app.admin_prefix', 'admin'), ltrim((string) $uri, '/')],
            fn ($segment) => $segment !== null && $segment !== ''
        );

        return url(implode('/', $segments));
    }
}

if (! function_exists('setting')) {
    /**
     * Read an application setting value.
     */
    function setting(string $key, mixed $default = null): mixed
    {
        if (! app()->bound(SettingContract::class)) {
            return $default;
        }

        return app(SettingContract::class)->get($key, $default);
    }
}

if (! function_exists('home_url')) {
    /**
     * Build an absolute URL on the public front end, honouring the
     * `multiple_language` setting.
     *
     * In `prefix` mode the default language stays unprefixed while every other
     * language is served under its `{locale}` segment, e.g. `/posts/hello` and
     * `/vi/posts/hello`.
     */
    function home_url(?string $uri = null, ?string $locale = null): string
    {
        $locale ??= app()->getLocale();
        $multipleLanguage = setting('multiple_language', 'none');
        $language = setting('language', config('translatable.fallback_locale', 'en'));
        $url = url('/');

        if ($multipleLanguage === 'prefix' && $language !== $locale) {
            $url = rtrim($url.'/'.$locale, '/');
        }

        return $uri ? $url.'/'.trim($uri, '/') : $url;
    }
}

if (! function_exists('add_action')) {
    function add_action(string $hook, callable $callback, int $priority = 10): void
    {
        app(HookContract::class)->addAction($hook, $callback, $priority);
    }
}

if (! function_exists('do_action')) {
    function do_action(string $hook, mixed ...$args): void
    {
        app(HookContract::class)->doAction($hook, ...$args);
    }
}

if (! function_exists('remove_action')) {
    function remove_action(string $hook, callable $callback, int $priority = 10): bool
    {
        return app(HookContract::class)->removeAction($hook, $callback, $priority);
    }
}

if (! function_exists('has_action')) {
    function has_action(string $hook, ?callable $callback = null): bool|int
    {
        return app(HookContract::class)->hasAction($hook, $callback);
    }
}

if (! function_exists('add_filter')) {
    function add_filter(string $hook, callable $callback, int $priority = 10): void
    {
        app(HookContract::class)->addFilter($hook, $callback, $priority);
    }
}

if (! function_exists('apply_filters')) {
    function apply_filters(string $hook, mixed $value, mixed ...$args): mixed
    {
        return app(HookContract::class)->applyFilters($hook, $value, ...$args);
    }
}

if (! function_exists('remove_filter')) {
    function remove_filter(string $hook, callable $callback, int $priority = 10): bool
    {
        return app(HookContract::class)->removeFilter($hook, $callback, $priority);
    }
}

if (! function_exists('has_filter')) {
    function has_filter(string $hook, ?callable $callback = null): bool|int
    {
        return app(HookContract::class)->hasFilter($hook, $callback);
    }
}

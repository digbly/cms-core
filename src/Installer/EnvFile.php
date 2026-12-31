<?php

namespace Digbly\Core\Installer;

use RuntimeException;

/**
 * Reads and rewrites the application's `.env` file while preserving the
 * comments and keys it does not change.
 */
class EnvFile
{
    public function path(): string
    {
        $path = config('installer.env_file');

        return is_string($path) && $path !== '' ? $path : base_path('.env');
    }

    /**
     * Set one or more keys in the environment file.
     *
     * @param  array<string, string|null>  $values
     */
    public function set(array $values): void
    {
        $path = $this->path();
        $contents = $this->read($path);

        foreach ($values as $key => $value) {
            $line = $key.'='.self::encode((string) $value);
            $pattern = '/^[ \t]*(?:export[ \t]+)?'.preg_quote($key, '/').'[ \t]*=.*$/m';

            if (preg_match($pattern, $contents) === 1) {
                $contents = preg_replace_callback(
                    $pattern,
                    static fn (): string => $line,
                    $contents,
                    1,
                ) ?? $contents;

                continue;
            }

            if ($contents !== '' && ! str_ends_with($contents, "\n")) {
                $contents .= "\n";
            }

            $contents .= $line."\n";
        }

        $this->write($path, $contents);
    }

    /**
     * Generate and persist an application key when the application has none.
     */
    public function ensureAppKey(): void
    {
        $current = config('app.key');

        if (is_string($current) && $current !== '') {
            return;
        }

        $key = 'base64:'.base64_encode(random_bytes(32));
        config(['app.key' => $key]);

        $this->set(['APP_KEY' => $key]);
    }

    /**
     * Quote a value when dotenv would otherwise split or corrupt it.
     */
    public static function encode(string $value): string
    {
        if ($value === '') {
            return '';
        }

        if (preg_match('/^[A-Za-z0-9_.\/:@+-]+$/', $value) === 1) {
            return $value;
        }

        return '"'.str_replace(
            ['\\', '"', "\n", "\r"],
            ['\\\\', '\\"', '\\n', '\\r'],
            $value,
        ).'"';
    }

    protected function read(string $path): string
    {
        if (is_file($path)) {
            $contents = file_get_contents($path);

            if ($contents === false) {
                throw new RuntimeException("Unable to read environment file [{$path}].");
            }

            return str_replace(["\r\n", "\r"], "\n", $contents);
        }

        $example = base_path('.env.example');

        if (is_file($example)) {
            $contents = file_get_contents($example);

            if ($contents === false) {
                throw new RuntimeException("Unable to read example environment file [{$example}].");
            }

            return str_replace(["\r\n", "\r"], "\n", $contents);
        }

        return '';
    }

    protected function write(string $path, string $contents): void
    {
        $directory = dirname($path);

        if (! is_dir($directory) && ! @mkdir($directory, 0755, true) && ! is_dir($directory)) {
            throw new RuntimeException("Unable to create directory [{$directory}].");
        }

        $permissions = is_file($path) ? (fileperms($path) & 0777) : null;
        $temporary = $path.'.tmp-'.bin2hex(random_bytes(4));

        if (file_put_contents($temporary, $contents, LOCK_EX) === false) {
            throw new RuntimeException("Unable to write environment file [{$path}].");
        }

        if ($permissions !== null) {
            @chmod($temporary, $permissions);
        }

        if (! @rename($temporary, $path)) {
            @unlink($temporary);

            throw new RuntimeException("Unable to replace environment file [{$path}].");
        }

        // A cached configuration would keep serving the old key or database
        // settings on the next request.
        if (function_exists('app') && app()->configurationIsCached()) {
            $cached = app()->getCachedConfigPath();

            if (is_string($cached) && is_file($cached)) {
                @unlink($cached);
            }
        }
    }
}

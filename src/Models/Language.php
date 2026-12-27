<?php

namespace Digbly\Core\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

class Language extends Model
{
    protected $table = 'languages';

    protected $fillable = [
        'code',
        'name',
        'is_default',
    ];

    protected $casts = [
        'is_default' => 'boolean',
    ];

    /**
     * All languages keyed by their code.
     */
    public static function languages(): Collection
    {
        return static::query()->get()->keyBy('code');
    }

    /**
     * @return list<string>
     */
    public static function codes(): array
    {
        return array_values(static::languages()->keys()->all());
    }

    /**
     * @return list<string>
     */
    public static function codesWithoutFallback(): array
    {
        return array_values(
            static::languages()
                ->keys()
                ->reject(fn (string $code) => $code === config('translatable.fallback_locale'))
                ->all()
        );
    }

    /**
     * Codes used to build the content translation tabs, default language first.
     *
     * @return list<string>
     */
    public static function tabCodes(): array
    {
        $default = static::default();

        return static::query()
            ->orderBy('id')
            ->pluck('code')
            ->sortBy(fn (string $code): int => $code === $default ? 0 : 1)
            ->values()
            ->all();
    }

    /**
     * Codes editable in admin forms: every language when the site is
     * multilingual, otherwise only the default one.
     *
     * @return list<string>
     */
    public static function formLocales(): array
    {
        if (setting('multiple_language', 'none') === 'none') {
            return [static::default()];
        }

        return static::tabCodes() ?: [static::default()];
    }

    /**
     * The default language code.
     */
    public static function default(): string
    {
        return setting('language')
            ?? static::query()->where('is_default', true)->value('code')
            ?? config('translatable.fallback_locale');
    }

    public static function existsCode(string $code): bool
    {
        return static::query()->where('code', $code)->exists();
    }
}

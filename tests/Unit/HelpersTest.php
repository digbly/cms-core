<?php

namespace Digbly\Core\Tests\Unit;

use Digbly\Core\Contracts\Setting;
use Digbly\Core\Contracts\ThemeSetting;
use Digbly\Core\Tests\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

class HelpersTest extends TestCase
{
    public function test_trans_or_returns_translation_or_fallback(): void
    {
        app('translator')->addLines(['messages.hello' => 'Hello'], 'en');

        $this->assertSame('Hello', trans_or('messages.hello', 'Fallback'));
        $this->assertSame('Fallback', trans_or('messages.missing', 'Fallback'));
        $this->assertSame('', trans_or('messages.missing'));
    }

    public function test_trans_or_uses_fallback_when_key_resolves_to_a_group(): void
    {
        app('translator')->addLines(['messages.group.item' => 'x'], 'en');

        $this->assertSame('Fallback', trans_or('messages.group', 'Fallback'));
    }

    #[DataProvider('jsonValues')]
    public function test_is_json(mixed $value, bool $expected): void
    {
        $this->assertSame($expected, is_json($value));
    }

    public static function jsonValues(): array
    {
        return [
            'object' => ['{"a":1}', true],
            'list' => ['[1,2]', true],
            'scalar number' => ['1', true],
            'literal null' => ['null', true],
            'empty string' => ['', false],
            'plain text' => ['hello', false],
            'broken' => ['{"a":', false],
            'not a string' => [['a'], false],
            'null' => [null, false],
        ];
    }

    public function test_admin_url_uses_the_configured_prefix(): void
    {
        config(['app.admin_prefix' => 'backend']);

        $this->assertSame(url('backend'), admin_url());
        $this->assertSame(url('backend/users'), admin_url('/users'));
    }

    public function test_admin_url_with_an_empty_prefix(): void
    {
        config(['app.admin_prefix' => '']);

        $this->assertSame(url('users'), admin_url('users'));
    }

    public function test_setting_and_theme_setting_helpers_read_the_repositories(): void
    {
        app(Setting::class)->set('title', 'My site');
        app(ThemeSetting::class)->set('color', 'red');

        $this->assertSame('My site', setting('title'));
        $this->assertSame('none', setting('missing', 'none'));
        $this->assertSame('red', theme_setting('color'));
        $this->assertSame('blue', theme_setting('missing', 'blue'));
        $this->assertSame(app(ThemeSetting::class), theme_setting());
    }

    public function test_home_url_ignores_the_locale_in_single_language_mode(): void
    {
        $this->assertSame(url('/'), home_url(null, 'vi'));
        $this->assertSame(url('posts/hello'), home_url('/posts/hello/', 'vi'));
    }

    public function test_home_url_prefixes_non_default_locales_in_prefix_mode(): void
    {
        app(Setting::class)->sets(['multiple_language' => 'prefix', 'language' => 'en']);

        $this->assertSame(url('posts'), home_url('posts', 'en'));
        $this->assertSame(url('vi'), home_url(null, 'vi'));
        $this->assertSame(url('vi/posts'), home_url('posts', 'vi'));
    }
}

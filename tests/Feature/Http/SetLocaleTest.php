<?php

namespace Digbly\Core\Tests\Feature\Http;

use Digbly\Core\Contracts\Setting;
use Digbly\Core\Http\Middleware\SetLocale;
use Digbly\Core\Tests\TestCase;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use PHPUnit\Framework\Attributes\DataProvider;

class SetLocaleTest extends TestCase
{
    #[DataProvider('requests')]
    public function test_locale_resolution(string $mode, string $url, ?string $session, string $expected): void
    {
        app(Setting::class)->set('multiple_language', $mode);

        if ($session !== null) {
            session(['locale' => $session]);
        }

        (new SetLocale)->handle(Request::create($url), fn () => new Response);

        $this->assertSame($expected, app()->getLocale());
        $this->assertSame($expected, config('translatable.locale'));
    }

    public static function requests(): array
    {
        return [
            'single language ignores the url' => ['none', 'http://vi.example.com/vi?hl=vi', 'vi', 'en'],
            'session query parameter' => ['session', 'http://example.com/?hl=vi', null, 'vi'],
            'session stored value' => ['session', 'http://example.com/', 'vi', 'vi'],
            'session default' => ['session', 'http://example.com/', null, 'en'],
            'session query wins over stored value' => ['session', 'http://example.com/?hl=en', 'vi', 'en'],
            'session unknown query' => ['session', 'http://example.com/?hl=zzz', null, 'en'],
            'session unknown query keeps stored value' => ['session', 'http://example.com/?hl=zzz', 'vi', 'vi'],
            'session array query' => ['session', 'http://example.com/?hl[]=vi', null, 'en'],
            'session empty query' => ['session', 'http://example.com/?hl=', 'vi', 'vi'],
            'session unknown stored value' => ['session', 'http://example.com/', 'zzz', 'en'],
            'prefix known language' => ['prefix', 'http://example.com/vi/posts', null, 'vi'],
            'prefix unknown segment' => ['prefix', 'http://example.com/posts', null, 'en'],
            'prefix root' => ['prefix', 'http://example.com/', null, 'en'],
            'subdomain known language' => ['subdomain', 'http://vi.example.com/', null, 'vi'],
            'subdomain unknown' => ['subdomain', 'http://www.example.com/', null, 'en'],
        ];
    }

    public function test_the_locale_route_parameter_is_removed(): void
    {
        $this->app['router']->middleware(SetLocale::class)->get(
            '{locale}/probe',
            fn (Request $request) => array_keys($request->route()->parameters())
        );

        $this->get('vi/probe')->assertExactJson([]);
    }
}

<?php

namespace Digbly\Core\Tests\Unit\Support;

use Digbly\Core\Support\HtmlSanitizer;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class HtmlSanitizerTest extends TestCase
{
    #[DataProvider('html')]
    public function test_sanitize(?string $input, string $expected): void
    {
        $this->assertSame($expected, (new HtmlSanitizer)->sanitize($input));
    }

    public static function html(): array
    {
        return [
            'null' => [null, ''],
            'blank' => ['   ', ''],
            'keeps utf-8' => ['<p>Tiếng Việt</p>', '<p>Tiếng Việt</p>'],
            'drops script with content' => ['<p>a</p><script>alert(1)</script>', '<p>a</p>'],
            'unwraps unknown tags' => ['<custom><b>a</b></custom>', '<b>a</b>'],
            'removes comments' => ['<p>a<!-- secret --></p>', '<p>a</p>'],
            'removes event handlers' => ['<p onclick="x()">a</p>', '<p>a</p>'],
            'removes unsafe href' => ['<a href="javascript:alert(1)">a</a>', '<a>a</a>'],
            'adds rel to targeted links' => [
                '<a href="/a" target="_blank" rel="opener">a</a>',
                '<a href="/a" target="_blank" rel="noopener noreferrer">a</a>',
            ],
            'filters style' => [
                '<p style="color:red; text-align: CENTER">a</p>',
                '<p style="text-align: center">a</p>',
            ],
            'drops empty style' => ['<p style="color:red">a</p>', '<p>a</p>'],
        ];
    }

    #[DataProvider('urls')]
    public function test_is_safe_url(string $url, bool $safe): void
    {
        $this->assertSame($safe, (new HtmlSanitizer)->isSafeUrl($url));
    }

    public static function urls(): array
    {
        return [
            ['', true],
            ['/path', true],
            ['#anchor', true],
            ['relative/page', true],
            ['https://example.com', true],
            ['mailto:a@example.com', true],
            ['tel:123', true],
            ['JavaScript:alert(1)', false],
            ["java\tscript:alert(1)", false],
            ['javascript&#58;alert(1)', false],
            ['data:text/html,x', false],
            ['vbscript:x', false],
        ];
    }
}

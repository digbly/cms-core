<?php

namespace Digbly\Core\Tests\Feature\Http;

use Digbly\Core\Http\Requests\Admin\IndexMediaRequest;
use Digbly\Core\Http\Requests\Admin\StoreMediaRequest;
use Digbly\Core\Http\Requests\Admin\UpdateMediaRequest;
use Digbly\Core\Tests\TestCase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Validator;
use PHPUnit\Framework\Attributes\DataProvider;

class MediaRequestsTest extends TestCase
{
    #[DataProvider('indexInput')]
    public function test_index_rules(array $input, bool $valid): void
    {
        $this->assertSame($valid, Validator::make($input, (new IndexMediaRequest)->rules())->passes());
    }

    public static function indexInput(): array
    {
        return [
            'empty' => [[], true],
            'full' => [['type' => 'image', 'month' => '2026-09', 'sort' => 'title', 'direction' => 'asc', 'per_page' => 100], true],
            'bad month' => [['month' => '2026-9-1'], false],
            'bad sort column' => [['sort' => 'password'], false],
            'per page too large' => [['per_page' => 101], false],
            'page zero' => [['page' => 0], false],
        ];
    }

    public function test_store_requires_a_file_and_rejects_dangerous_types(): void
    {
        $rules = (new StoreMediaRequest)->rules();
        $passes = fn (array $input) => Validator::make($input, $rules)->passes();

        $this->assertTrue($passes(['file' => UploadedFile::fake()->image('a.png')]));
        $this->assertTrue($passes(['files' => [UploadedFile::fake()->image('a.png')]]));
        $this->assertFalse($passes([]));
        $this->assertFalse($passes(['file' => UploadedFile::fake()->create('a.svg', 1, 'image/svg+xml')]));
        $this->assertFalse($passes(['file' => UploadedFile::fake()->create('a.php', 1, 'text/x-php')]));
        $this->assertFalse($passes(['file' => UploadedFile::fake()->create('a.pdf', 10241, 'application/pdf')]));
        $this->assertFalse($passes(['files' => array_fill(0, 21, UploadedFile::fake()->image('a.png'))]));
    }

    public function test_update_limits_string_lengths(): void
    {
        $rules = (new UpdateMediaRequest)->rules();

        $this->assertTrue(Validator::make(['title' => null], $rules)->passes());
        $this->assertFalse(Validator::make(['title' => str_repeat('a', 256)], $rules)->passes());
    }
}

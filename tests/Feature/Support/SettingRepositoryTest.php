<?php

namespace Digbly\Core\Tests\Feature\Support;

use Digbly\Core\Contracts\Setting;
use Digbly\Core\Contracts\ThemeSetting;
use Digbly\Core\Tests\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

class SettingRepositoryTest extends TestCase
{
    #[DataProvider('repositories')]
    public function test_values_fall_back_to_the_definition_then_the_argument(string $contract): void
    {
        $repository = app($contract);
        $repository->make('title')->default('Declared');

        $this->assertSame('Declared', $repository->get('title', 'Argument'));
        $this->assertSame('Argument', $repository->get('unknown', 'Argument'));

        $repository->set('title', 'Stored');

        $this->assertSame('Stored', $repository->get('title'));
    }

    #[DataProvider('repositories')]
    public function test_typed_getters(string $contract): void
    {
        $repository = app($contract);
        $repository->sets(['flag' => 'false', 'on' => '1', 'number' => '12abc', 'ratio' => '1.5']);

        $this->assertFalse($repository->boolean('flag'));
        $this->assertTrue($repository->boolean('on'));
        $this->assertSame(12, $repository->integer('number'));
        $this->assertSame(1.5, $repository->float('ratio'));
        $this->assertNull($repository->boolean('missing'));
        $this->assertNull($repository->integer('missing'));
        $this->assertNull($repository->float('missing'));
    }

    #[DataProvider('repositories')]
    public function test_bulk_reads_writes_and_keys(string $contract): void
    {
        $repository = app($contract);
        $repository->make('a')->default('A');
        $repository->make('b');

        $written = $repository->sets(['b' => ['x' => 1]]);

        $this->assertSame(['b' => ['x' => 1]], $written->all());
        $this->assertSame(['a' => 'A', 'b' => ['x' => 1], 'c' => 'd'], $repository->gets(['a', 'b', 'c'], 'd'));
        $this->assertSame(['a' => 'A', 'b' => ['x' => 1]], $repository->all()->all());
        $this->assertSame(['a', 'b'], $repository->keys()->all());
        $this->assertSame(['b'], $repository->keys(['b', 'zzz'])->all());
    }

    #[DataProvider('repositories')]
    public function test_writing_invalidates_the_memoised_values(string $contract): void
    {
        $repository = app($contract);
        $repository->set('key', 'old');
        $this->assertSame('old', $repository->get('key'));

        $repository->set('key', 'new');

        $this->assertSame('new', $repository->get('key'));
    }

    public static function repositories(): array
    {
        return [
            'setting' => [Setting::class],
            'theme setting' => [ThemeSetting::class],
        ];
    }

    public function test_translatable_settings_are_stored_per_locale(): void
    {
        $settings = app(Setting::class);
        $settings->make('slogan')->translatable();

        $settings->locale('en')->set('slogan', 'Hello');
        $settings->locale('vi')->set('slogan', 'Xin chào');

        $this->assertSame('Xin chào', $settings->locale('vi')->get('slogan'));
        $this->assertSame('Hello', $settings->locale('en')->get('slogan'));
        $this->assertNull($settings->locale('fr')->get('slogan'));
        $this->assertEquals(
            ['en' => 'Hello', 'vi' => 'Xin chào'],
            $settings->localized()->get('slogan')->all()
        );
    }
}

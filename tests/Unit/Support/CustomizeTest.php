<?php

namespace Digbly\Core\Tests\Unit\Support;

use Digbly\Core\Support\Customizes\Customize;
use Digbly\Core\Support\Customizes\CustomizeControl;
use Digbly\Core\Support\Customizes\CustomizeRegistry;
use Digbly\Core\Tests\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

class CustomizeTest extends TestCase
{
    #[DataProvider('types')]
    public function test_items_can_be_added_read_and_removed(string $type): void
    {
        $customize = new Customize;
        $customize->{'add'.$type}('main', ['title' => 'Main']);

        $this->assertSame(['title' => 'Main', 'key' => 'main'], $customize->{'get'.$type}('main')->all());
        $this->assertCount(1, $customize->{'get'.$type}());

        $customize->{'remove'.$type}('main');

        $this->assertCount(0, $customize->{'get'.$type}());
    }

    public static function types(): array
    {
        return [['Panel'], ['Section'], ['Setting']];
    }

    #[DataProvider('getters')]
    public function test_an_unknown_key_returns_null(string $getter): void
    {
        $this->assertNull((new Customize)->{$getter}('missing'));
    }

    public static function getters(): array
    {
        return [['getPanel'], ['getSection'], ['getSetting'], ['getControl']];
    }

    public function test_controls_keep_their_key(): void
    {
        $customize = new Customize;
        $customize->addControl(new CustomizeControl('logo', ['type' => 'image']));

        $this->assertSame(['type' => 'image', 'key' => 'logo'], $customize->getControl('logo')->all());

        $customize->removeControl('logo');

        $this->assertCount(0, $customize->getControl());
    }

    public function test_registry_applies_callbacks_in_order_and_can_be_flushed(): void
    {
        $registry = new CustomizeRegistry;
        $registry->register(fn (Customize $c) => $c->addPanel('a', ['title' => 'first']));
        $registry->register(fn (Customize $c) => $c->addPanel('a', ['title' => 'second']));

        $this->assertSame('second', $registry->apply(new Customize)->getPanel('a')->get('title'));

        $registry->flush();

        $this->assertCount(0, $registry->apply(new Customize)->getPanel());
    }
}

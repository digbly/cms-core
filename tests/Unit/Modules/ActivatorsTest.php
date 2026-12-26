<?php

namespace Digbly\Core\Tests\Unit\Modules;

use Digbly\Core\Contracts\Setting;
use Digbly\Core\Modules\DatabaseActivator;
use Digbly\Core\Modules\TestingActivator;
use Digbly\Core\Tests\TestCase;
use RuntimeException;

class ActivatorsTest extends TestCase
{
    public function test_testing_activator_treats_every_module_as_enabled(): void
    {
        $activator = new TestingActivator;
        $activator->setActiveByName('Blog', false);

        $this->assertTrue($activator->hasStatus('Blog', true));
        $this->assertFalse($activator->hasStatus('Blog', false));
    }

    public function test_database_activator_persists_statuses(): void
    {
        $activator = new DatabaseActivator($this->app);

        $this->assertTrue($activator->hasStatus('Blog', false));

        $activator->setActiveByName('Blog', true);
        $activator->setActiveByName('Shop', true);
        $this->assertTrue((new DatabaseActivator($this->app))->hasStatus('Blog', true));

        $activator->setActiveByName('Blog', false);
        $this->assertSame(['Shop' => true], $activator->getModulesStatuses());

        $activator->reset();
        $this->assertSame([], $activator->getModulesStatuses());
    }

    public function test_database_activator_returns_no_statuses_when_settings_are_unreadable(): void
    {
        $this->mock(Setting::class)->shouldReceive('get')->andThrow(new RuntimeException('no table'));

        $this->assertSame([], (new DatabaseActivator($this->app))->getModulesStatuses());
    }

    public function test_database_activator_ignores_a_corrupted_value(): void
    {
        app(Setting::class)->set('plugin_statuses', 'not-an-array');

        $this->assertSame([], (new DatabaseActivator($this->app))->getModulesStatuses());
    }
}

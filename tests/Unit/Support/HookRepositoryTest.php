<?php

namespace Digbly\Core\Tests\Unit\Support;

use Digbly\Core\Support\HookRepository;
use PHPUnit\Framework\TestCase;
use RuntimeException;

class HookRepositoryTest extends TestCase
{
    public function test_filters_run_by_priority_then_registration_order(): void
    {
        $hooks = new HookRepository;
        $hooks->addFilter('title', fn (string $value): string => $value.'c', 20);
        $hooks->addFilter('title', fn (string $value): string => $value.'a', 5);
        $hooks->addFilter('title', fn (string $value): string => $value.'b', 5);

        $this->assertSame('abc', $hooks->applyFilters('title', ''));
    }

    public function test_filter_returns_the_value_untouched_without_callbacks(): void
    {
        $this->assertSame('value', (new HookRepository)->applyFilters('missing', 'value'));
    }

    public function test_callbacks_receive_every_argument(): void
    {
        $hooks = new HookRepository;
        $received = [];
        $hooks->addAction('saved', function (mixed ...$args) use (&$received): void {
            $received = $args;
        });
        $hooks->addFilter('sum', fn (int $value, int $a, int $b): int => $value + $a + $b);

        $hooks->doAction('saved', 'page', 2);

        $this->assertSame(['page', 2], $received);
        $this->assertSame(6, $hooks->applyFilters('sum', 1, 2, 3));
    }

    public function test_the_same_callback_is_registered_once_per_priority(): void
    {
        $hooks = new HookRepository;
        $callback = fn (int $value): int => $value + 1;

        $hooks->addFilter('count', $callback);
        $hooks->addFilter('count', $callback);

        $this->assertSame(1, $hooks->applyFilters('count', 0));
    }

    public function test_remove_and_has(): void
    {
        $hooks = new HookRepository;
        $callback = fn (string $value): string => 'changed';

        $hooks->addFilter('name', $callback, 0);

        $this->assertTrue($hooks->hasFilter('name'));
        $this->assertSame(0, $hooks->hasFilter('name', $callback));
        $this->assertFalse($hooks->removeFilter('name', $callback));
        $this->assertTrue($hooks->removeFilter('name', $callback, 0));
        $this->assertFalse($hooks->hasFilter('name'));
        $this->assertFalse($hooks->hasFilter('name', $callback));
        $this->assertSame('value', $hooks->applyFilters('name', 'value'));
    }

    public function test_changes_made_while_running_apply_to_the_next_run(): void
    {
        $hooks = new HookRepository;
        $runs = 0;
        $late = function () use (&$runs): void {
            $runs++;
        };
        $hooks->addAction('boot', fn () => $hooks->addAction('boot', $late, 20));

        $hooks->doAction('boot');
        $this->assertSame(0, $runs);

        $hooks->doAction('boot');
        $this->assertSame(1, $runs);
    }

    public function test_exceptions_reach_the_caller(): void
    {
        $hooks = new HookRepository;
        $hooks->addAction('boot', fn () => throw new RuntimeException('broken'));

        $this->expectExceptionMessage('broken');

        $hooks->doAction('boot');
    }
}

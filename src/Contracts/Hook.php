<?php

namespace Digbly\Core\Contracts;

/**
 * WordPress-like actions and filters. Both share one registry; callbacks run by
 * ascending priority and, within one priority, in registration order.
 */
interface Hook
{
    public function addAction(string $hook, callable $callback, int $priority = 10): void;

    public function doAction(string $hook, mixed ...$args): void;

    public function removeAction(string $hook, callable $callback, int $priority = 10): bool;

    public function hasAction(string $hook, ?callable $callback = null): bool|int;

    public function addFilter(string $hook, callable $callback, int $priority = 10): void;

    public function applyFilters(string $hook, mixed $value, mixed ...$args): mixed;

    public function removeFilter(string $hook, callable $callback, int $priority = 10): bool;

    public function hasFilter(string $hook, ?callable $callback = null): bool|int;
}

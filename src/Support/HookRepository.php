<?php

namespace Digbly\Core\Support;

use Digbly\Core\Contracts\Hook;

class HookRepository implements Hook
{
    /**
     * @var array<string, array<int, list<callable>>>
     */
    protected array $hooks = [];

    public function addAction(string $hook, callable $callback, int $priority = 10): void
    {
        $this->addFilter($hook, $callback, $priority);
    }

    public function doAction(string $hook, mixed ...$args): void
    {
        foreach ($this->callbacks($hook) as $callback) {
            $callback(...$args);
        }
    }

    public function removeAction(string $hook, callable $callback, int $priority = 10): bool
    {
        return $this->removeFilter($hook, $callback, $priority);
    }

    public function hasAction(string $hook, ?callable $callback = null): bool|int
    {
        return $this->hasFilter($hook, $callback);
    }

    public function addFilter(string $hook, callable $callback, int $priority = 10): void
    {
        // Registering the same callback twice at one priority has no effect.
        if (in_array($callback, $this->hooks[$hook][$priority] ?? [], true)) {
            return;
        }

        $this->hooks[$hook][$priority][] = $callback;

        ksort($this->hooks[$hook]);
    }

    public function applyFilters(string $hook, mixed $value, mixed ...$args): mixed
    {
        foreach ($this->callbacks($hook) as $callback) {
            $value = $callback($value, ...$args);
        }

        return $value;
    }

    public function removeFilter(string $hook, callable $callback, int $priority = 10): bool
    {
        $callbacks = $this->hooks[$hook][$priority] ?? [];
        $index = array_search($callback, $callbacks, true);

        if ($index === false) {
            return false;
        }

        array_splice($callbacks, $index, 1);

        if ($callbacks === []) {
            unset($this->hooks[$hook][$priority]);
        } else {
            $this->hooks[$hook][$priority] = $callbacks;
        }

        if ($this->hooks[$hook] === []) {
            unset($this->hooks[$hook]);
        }

        return true;
    }

    /**
     * Without a callback, tell whether the hook has any. With one, return its
     * priority or false, so compare the result with `!== false`.
     */
    public function hasFilter(string $hook, ?callable $callback = null): bool|int
    {
        if ($callback === null) {
            return isset($this->hooks[$hook]);
        }

        foreach ($this->hooks[$hook] ?? [] as $priority => $callbacks) {
            if (in_array($callback, $callbacks, true)) {
                return $priority;
            }
        }

        return false;
    }

    /**
     * Snapshot of the callbacks in execution order, so changes made while a
     * hook runs only apply to the next run.
     *
     * @return list<callable>
     */
    protected function callbacks(string $hook): array
    {
        return array_merge(...array_values($this->hooks[$hook] ?? []));
    }
}

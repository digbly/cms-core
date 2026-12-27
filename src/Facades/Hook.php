<?php

namespace Digbly\Core\Facades;

use Digbly\Core\Contracts\Hook as HookContract;
use Digbly\Core\Support\HookRepository;
use Illuminate\Support\Facades\Facade;

/**
 * @method static void addAction(string $hook, callable $callback, int $priority = 10)
 * @method static void doAction(string $hook, mixed ...$args)
 * @method static bool removeAction(string $hook, callable $callback, int $priority = 10)
 * @method static bool|int hasAction(string $hook, ?callable $callback = null)
 * @method static void addFilter(string $hook, callable $callback, int $priority = 10)
 * @method static mixed applyFilters(string $hook, mixed $value, mixed ...$args)
 * @method static bool removeFilter(string $hook, callable $callback, int $priority = 10)
 * @method static bool|int hasFilter(string $hook, ?callable $callback = null)
 *
 * @see HookRepository
 */
class Hook extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return HookContract::class;
    }
}

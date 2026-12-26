<?php

namespace Digbly\Core\Facades;

use Digbly\Core\Contracts\Widget as WidgetContract;
use Digbly\Core\Support\Entities\Widget as WidgetEntity;
use Digbly\Core\Support\WidgetRepository;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Facade;

/**
 * @method static void make(string $key, callable $callback)
 * @method static null|WidgetEntity get(string $key)
 * @method static Collection all()
 *
 * @see WidgetRepository
 */
class Widget extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return WidgetContract::class;
    }
}

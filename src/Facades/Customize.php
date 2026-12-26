<?php

namespace Digbly\Core\Facades;

use Digbly\Core\Support\Customizes\CustomizeRegistry;
use Illuminate\Support\Facades\Facade;

/**
 * @method static void register(callable $callback)
 * @method static \Digbly\Core\Support\Customizes\Customize apply(\Digbly\Core\Support\Customizes\Customize $customize)
 *
 * @see CustomizeRegistry
 */
class Customize extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return CustomizeRegistry::class;
    }
}

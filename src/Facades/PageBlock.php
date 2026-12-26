<?php

namespace Digbly\Core\Facades;

use Digbly\Core\Contracts\PageBlock as PageBlockContract;
use Digbly\Core\Support\Entities\PageBlock as PageBlockEntity;
use Digbly\Core\Support\PageBlockRepository;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Facade;

/**
 * @method static void make(string $key, callable $callback)
 * @method static null|PageBlockEntity get(string $key)
 * @method static Collection all()
 *
 * @see PageBlockRepository
 */
class PageBlock extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return PageBlockContract::class;
    }
}

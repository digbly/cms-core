<?php

namespace Digbly\Core\Facades;

use Digbly\Core\Contracts\PageTemplate as PageTemplateContract;
use Digbly\Core\Support\Entities\PageTemplate as PageTemplateEntity;
use Digbly\Core\Support\PageTemplateRepository;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Facade;

/**
 * @method static void make(string $key, callable $callback)
 * @method static null|PageTemplateEntity get(string $key)
 * @method static Collection all()
 *
 * @see PageTemplateRepository
 */
class PageTemplate extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return PageTemplateContract::class;
    }
}

<?php

namespace Digbly\Core\Tests\Unit;

use Digbly\Core\Enums\PageStatus;
use PHPUnit\Framework\TestCase;

class PageStatusTest extends TestCase
{
    public function test_all_maps_values_to_labels(): void
    {
        $this->assertSame(['published' => 'Published', 'draft' => 'Draft'], PageStatus::all());
    }
}

<?php

namespace Digbly\Core\Tests\Unit\Support;

use Digbly\Core\Support\DatePathGenerator;
use Digbly\Core\Tests\TestCase;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class DatePathGeneratorTest extends TestCase
{
    public function test_paths_are_grouped_by_creation_date_and_media_key(): void
    {
        $media = (new Media)->forceFill(['id' => 7, 'created_at' => '2026-03-04 10:00:00']);
        $generator = new DatePathGenerator;

        $this->assertSame('2026/03/04/7/', $generator->getPath($media));
        $this->assertSame('2026/03/04/7/conversions/', $generator->getPathForConversions($media));
        $this->assertSame('2026/03/04/7/responsive-images/', $generator->getPathForResponsiveImages($media));
    }

    public function test_media_without_a_creation_date_uses_today(): void
    {
        $this->travelTo('2026-05-06');

        $this->assertSame('2026/05/06/1/', (new DatePathGenerator)->getPath((new Media)->forceFill(['id' => 1])));
    }
}

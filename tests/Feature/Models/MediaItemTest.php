<?php

namespace Digbly\Core\Tests\Feature\Models;

use Digbly\Core\Http\Resources\MediaResource;
use Digbly\Core\Models\MediaItem;
use Digbly\Core\Tests\TestCase;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class MediaItemTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
    }

    public function test_resource_of_an_item_without_a_file(): void
    {
        $data = $this->resource(MediaItem::factory()->create(['title' => null]));

        $this->assertNull($data['url']);
        $this->assertNull($data['thumb_url']);
        $this->assertNull($data['size_formatted']);
        $this->assertFalse($data['is_image']);
    }

    public function test_images_get_conversions_and_stored_dimensions(): void
    {
        $item = MediaItem::factory()->create(['title' => null]);
        $media = $item->addMedia(UploadedFile::fake()->image('photo.jpg', 600, 300))->toMediaCollection();

        MediaItem::storeDimensions($media);
        $data = $this->resource($item->fresh());

        $this->assertTrue($data['is_image']);
        $this->assertSame('photo', $data['title']);
        $this->assertSame([600, 300], [$data['width'], $data['height']]);
        $this->assertStringContainsString('/conversions/', $data['thumb_url']);
        $this->assertStringContainsString('/conversions/', $data['medium_url']);
    }

    public function test_documents_have_no_conversions_or_dimensions(): void
    {
        $item = MediaItem::factory()->create();
        $media = $item->addMedia(UploadedFile::fake()->createWithContent('doc.pdf', str_repeat('a', 2048)))
            ->toMediaCollection();

        MediaItem::storeDimensions($media);
        $data = $this->resource($item->fresh());

        $this->assertFalse($data['is_image']);
        $this->assertNull($data['thumb_url']);
        $this->assertNull($data['width']);
        $this->assertSame('2 KB', $data['size_formatted']);
    }

    public function test_a_new_upload_replaces_the_previous_file(): void
    {
        $item = MediaItem::factory()->create();
        $item->addMedia(UploadedFile::fake()->image('a.jpg'))->toMediaCollection();
        $item->addMedia(UploadedFile::fake()->image('b.jpg'))->toMediaCollection();

        $this->assertSame(['b.jpg'], $item->fresh()->getMedia()->pluck('file_name')->all());
    }

    protected function resource(MediaItem $item): array
    {
        return (new MediaResource($item))->toArray(new Request);
    }
}

<?php

namespace Digbly\Core\Tests\Feature\Admin;

use Digbly\Core\Auth\Models\User;
use Digbly\Core\Models\MediaItem;
use Digbly\Core\Tests\FeatureTestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;

class MediaChunkUploadTest extends FeatureTestCase
{
    use RefreshDatabase;

    private const CHUNK = 64;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Storage::fake('public');
        $this->artisan('permission:generate');
        config(['media-library.chunk_size' => self::CHUNK]);
        $this->actingAs(User::factory()->create(['is_super_admin' => true]), 'web');
    }

    protected function tearDown(): void
    {
        File::deleteDirectory(storage_path('app/media-chunks'));

        parent::tearDown();
    }

    public function test_chunks_are_assembled_into_one_media_item(): void
    {
        $content = $this->png();
        $id = (string) Str::uuid();
        $last = $this->totalChunks($content) - 1;

        for ($index = 0; $index < $last; $index++) {
            $this->send($id, $content, $index)->assertOk()->assertJson(['done' => false]);
        }

        $this->send($id, $content, $last)->assertOk()->assertJson(['done' => true]);

        // A retried final chunk must not create a second item.
        $this->send($id, $content, $last)->assertOk()->assertJson(['done' => true]);

        $this->assertDatabaseCount('media_items', 1);
        $media = MediaItem::query()->firstOrFail()->getFirstMedia();
        $this->assertSame('photo.png', $media->file_name);
        $this->assertSame($content, file_get_contents($media->getPath()));
    }

    public function test_missing_chunks_ask_the_client_to_restart(): void
    {
        $content = $this->png();

        $this->send((string) Str::uuid(), $content, $this->totalChunks($content) - 1)->assertStatus(409);

        $this->assertDatabaseCount('media_items', 0);
    }

    public function test_invalid_uploads_are_rejected(): void
    {
        $id = (string) Str::uuid();
        $content = $this->png();

        $this->send($id, $content, 0, ['file_name' => 'page.html'])->assertJsonValidationErrors('file_name');
        $this->send('../escape', $content, 0)->assertJsonValidationErrors('upload_id');
        $this->send($id, $content, 0, ['total_chunks' => 1000])->assertJsonValidationErrors('chunk');

        config(['media-library.max_file_size' => 10]);
        $this->send($id, $content, 0)->assertJsonValidationErrors('file_size');
    }

    public function test_content_must_match_an_allowed_type(): void
    {
        $this->send((string) Str::uuid(), '<?php echo 1;', 0)->assertJsonValidationErrors('file');

        $this->assertDatabaseCount('media_items', 0);
    }

    public function test_cancel_removes_the_stored_chunks(): void
    {
        $id = (string) Str::uuid();
        $this->send($id, $this->png(), 0)->assertOk();

        $this->deleteJson('/admin/media/chunk/'.$id)->assertNoContent();

        $this->assertSame([], File::glob(storage_path('app/media-chunks/*/'.$id)));
    }

    public function test_media_can_be_deleted_in_bulk(): void
    {
        $items = MediaItem::factory()->count(3)->create();

        $this->delete('/admin/media/bulk', ['ids' => $items->take(2)->modelKeys()])->assertRedirect();

        $this->assertDatabaseCount('media_items', 1);
    }

    public function test_chunk_upload_and_bulk_delete_require_permission(): void
    {
        $this->actingAs(User::factory()->create(), 'web');

        $this->send((string) Str::uuid(), $this->png(), 0)->assertForbidden();
        $this->deleteJson('/admin/media/bulk', ['ids' => [(string) Str::uuid()]])->assertForbidden();
    }

    private function png(): string
    {
        // Keep a reference: the temporary file is removed with the object.
        $image = UploadedFile::fake()->image('photo.png', 40, 40);

        return file_get_contents($image->getRealPath());
    }

    private function totalChunks(string $content): int
    {
        return (int) ceil(strlen($content) / self::CHUNK);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function send(string $id, string $content, int $index, array $overrides = []): TestResponse
    {
        return $this->post('/admin/media/chunk', array_merge([
            'upload_id' => $id,
            'chunk_index' => $index,
            'total_chunks' => $this->totalChunks($content),
            'file_name' => 'photo.png',
            'file_size' => strlen($content),
            'chunk' => UploadedFile::fake()->createWithContent('blob', substr($content, $index * self::CHUNK, self::CHUNK)),
        ], $overrides), ['Accept' => 'application/json']);
    }
}

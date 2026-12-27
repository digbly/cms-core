<?php

namespace Digbly\Core\Admin\Support;

use Digbly\Core\Models\MediaItem;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Collects the chunks of one upload on the local disk and turns them into a
 * media item. Folders are scoped by user, so an upload id cannot be hijacked.
 *
 * Chunks live on the local filesystem: applications running several web nodes
 * need sticky sessions or a shared storage path.
 */
class ChunkedMediaUpload
{
    private const TTL_SECONDS = 86400;

    public function __construct(
        private readonly string $userId,
        private readonly string $uploadId,
    ) {}

    /**
     * Store one chunk. Returns the media item once the last chunk arrived.
     */
    public function receive(UploadedFile $chunk, int $index, int $total, int $size, string $fileName): ?MediaItem
    {
        // The response of the final chunk may get lost; do not create twice.
        if ($item = $this->completedItem()) {
            return $item;
        }

        if ($index === 0) {
            $this->pruneStale();
        }

        File::ensureDirectoryExists($this->directory());
        $chunk->move($this->directory(), $index.'.part');

        if ($index < $total - 1) {
            return null;
        }

        $lock = Cache::lock('media-chunk:'.$this->userId.':'.$this->uploadId, 600);

        abort_unless($lock->get(), 423);

        try {
            return $this->completedItem() ?? $this->assemble($total, $size, $fileName);
        } finally {
            $lock->release();
        }
    }

    public function discard(): void
    {
        File::deleteDirectory($this->directory());
    }

    private function assemble(int $total, int $size, string $fileName): MediaItem
    {
        $parts = array_map(fn (int $index): string => $this->directory().'/'.$index.'.part', range(0, $total - 1));

        foreach ($parts as $part) {
            // 409 tells the client to send the whole file again.
            abort_unless(is_file($part), 409);
        }

        $path = $this->directory().'/assembled';
        $target = fopen($path, 'wb');

        foreach ($parts as $part) {
            $source = fopen($part, 'rb');
            stream_copy_to_stream($source, $target);
            fclose($source);
        }

        fclose($target);
        clearstatcache(true, $path);

        $this->verify($path, $size, $fileName);

        $item = MediaItem::query()->create(['uploaded_by' => $this->userId]);

        try {
            $media = $item->addMedia($path)
                ->usingName(pathinfo($fileName, PATHINFO_FILENAME))
                ->usingFileName($fileName)
                ->toMediaCollection('default');

            MediaItem::storeDimensions($media);
        } catch (Throwable $exception) {
            $item->delete();
            $this->discard();

            throw $exception;
        }

        File::delete([...$parts, $path]);
        File::put($this->directory().'/completed', (string) $item->getKey());

        do_action('media.uploaded', $item);

        return $item;
    }

    /**
     * Check the real content, which the individual chunks could not reveal.
     */
    private function verify(string $path, int $size, string $fileName): void
    {
        $validator = Validator::make(
            ['file' => new UploadedFile($path, $fileName, null, null, true)],
            // `mpga` is what content sniffing reports for MP3 files.
            ['file' => ['mimes:'.implode(',', [...MediaUploadSettings::EXTENSIONS, 'mpga'])]],
        );

        if (filesize($path) === $size && $validator->passes()) {
            return;
        }

        $this->discard();

        throw ValidationException::withMessages([
            'file' => $validator->errors()->first('file') ?: __('validation.uploaded', ['attribute' => 'file']),
        ]);
    }

    private function completedItem(): ?MediaItem
    {
        $marker = $this->directory().'/completed';

        return is_file($marker) ? MediaItem::query()->find(File::get($marker)) : null;
    }

    private function pruneStale(): void
    {
        foreach (File::glob($this->userDirectory().'/*') as $directory) {
            if (filemtime($directory) < time() - self::TTL_SECONDS) {
                File::deleteDirectory($directory);
            }
        }
    }

    private function userDirectory(): string
    {
        return storage_path('app/media-chunks/'.$this->userId);
    }

    private function directory(): string
    {
        return $this->userDirectory().'/'.$this->uploadId;
    }
}

<?php

namespace Digbly\Core\Admin\Support;

/**
 * Limits shared by the chunk upload endpoint and the admin upload UI.
 */
class MediaUploadSettings
{
    public const IMAGE_EXTENSIONS = ['jpg', 'jpeg', 'png', 'gif', 'webp'];

    /**
     * SVG is intentionally excluded: files are served from the public disk and
     * an uploaded SVG can execute scripts in the site origin (stored XSS).
     */
    public const EXTENSIONS = [
        ...self::IMAGE_EXTENSIONS,
        'pdf', 'doc', 'docx', 'xls', 'xlsx',
        'mp4', 'webm', 'mp3', 'zip',
    ];

    public static function maxFileSize(): int
    {
        return (int) config('media-library.max_file_size');
    }

    public static function chunkSize(): int
    {
        return (int) config('media-library.chunk_size', 1024 * 900);
    }

    /**
     * Configuration of the `mediaUploader` front-end component.
     *
     * @param  list<string>|null  $extensions
     * @return array<string, mixed>
     */
    public static function uploaderConfig(?array $extensions = null): array
    {
        $maxSize = self::maxFileSize();

        return [
            'url' => route('admin.media.chunk.store'),
            'cancelUrl' => str_replace(
                '00000000-0000-0000-0000-000000000000',
                '__UPLOAD__',
                route('admin.media.chunk.destroy', ['uploadId' => '00000000-0000-0000-0000-000000000000'])
            ),
            'chunkSize' => self::chunkSize(),
            'maxSize' => $maxSize,
            'extensions' => $extensions ?? self::EXTENSIONS,
            'messages' => [
                'badType' => __('admin.media.upload.badType'),
                'empty' => __('admin.media.upload.empty'),
                'tooLarge' => __('admin.media.upload.tooLarge', ['size' => self::formatSize($maxSize)]),
                'failed' => __('admin.media.errors.uploadFailed'),
                'session' => __('admin.media.upload.session'),
            ],
        ];
    }

    public static function formatSize(int $bytes): string
    {
        return round($bytes / (1024 * 1024), 1).'MB';
    }
}

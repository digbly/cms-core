<?php

namespace Digbly\Core\Admin\Http\Controllers\Admin;

use Digbly\Core\Admin\Enums\MediaPermission;
use Digbly\Core\Admin\Http\Controllers\Admin\Concerns\AuthorizesAdmin;
use Digbly\Core\Admin\Support\ChunkedMediaUpload;
use Digbly\Core\Admin\Support\MediaUploadSettings;
use Digbly\Core\Http\Controllers\Controller;
use Digbly\Core\Http\Requests\Admin\BulkDestroyMediaRequest;
use Digbly\Core\Http\Requests\Admin\IndexMediaRequest;
use Digbly\Core\Http\Requests\Admin\StoreMediaChunkRequest;
use Digbly\Core\Http\Requests\Admin\StoreMediaRequest;
use Digbly\Core\Http\Requests\Admin\UpdateMediaRequest;
use Digbly\Core\Http\Resources\MediaResource;
use Digbly\Core\Models\MediaItem;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class MediaController extends Controller
{
    use AuthorizesAdmin;

    public function index(IndexMediaRequest $request): View|RedirectResponse
    {
        $filters = $request->validated() + [
            'search' => null,
            'type' => null,
            'month' => null,
            'sort' => 'created_at',
            'direction' => 'desc',
        ];

        $query = MediaItem::query()
            ->with('media')
            ->when($filters['search'], function (Builder $query, string $search): void {
                $query->where(function (Builder $query) use ($search): void {
                    $query->where('title', 'like', "%{$search}%")
                        ->orWhere('alt', 'like', "%{$search}%")
                        ->orWhereHas('media', fn (Builder $query) => $query
                            ->where('name', 'like', "%{$search}%")
                            ->orWhere('file_name', 'like', "%{$search}%"));
                });
            })
            ->when(
                $filters['type'],
                fn (Builder $query, string $type) => $query->whereHas(
                    'media',
                    fn (Builder $query) => $type === 'image'
                        ? $query->where('mime_type', 'like', 'image/%')
                        : $query->where('mime_type', 'not like', 'image/%')
                )
            )
            ->when(
                $filters['month'],
                fn (Builder $query, string $month) => $query
                    ->whereYear('created_at', substr($month, 0, 4))
                    ->whereMonth('created_at', substr($month, 5, 2))
            )
            ->orderBy($filters['sort'], $filters['direction']);

        $items = apply_filters('media.query', $query, $filters)
            ->paginate((int) $request->validated('per_page', 24))
            ->withQueryString()
            ->through(fn (MediaItem $item): array => MediaResource::make($item)->resolve());

        // Deleting the last items of a page would otherwise leave it empty.
        if ($items->isEmpty() && $items->currentPage() > 1) {
            return redirect($items->url($items->lastPage()));
        }

        return view('admin::media.index', [
            'title' => __('admin.media.title'),
            'items' => $items,
            'filters' => [
                'search' => $filters['search'],
                'type' => $filters['type'],
                'month' => $filters['month'],
            ],
            'abilities' => [
                'create' => $this->allows($request, MediaPermission::MediaCreate->value),
                'update' => $this->allows($request, MediaPermission::MediaUpdate->value),
                'delete' => $this->allows($request, MediaPermission::MediaDelete->value),
            ],
            'upload' => MediaUploadSettings::uploaderConfig(),
        ]);
    }

    /**
     * JSON feed for the media picker (session-authenticated).
     */
    public function list(IndexMediaRequest $request): AnonymousResourceCollection
    {
        $filters = $request->validated();

        $query = MediaItem::query()
            ->with('media')
            ->when(
                $filters['search'] ?? null,
                fn (Builder $query, string $search) => $query->where(function (Builder $query) use ($search): void {
                    $query->where('title', 'like', "%{$search}%")
                        ->orWhere('alt', 'like', "%{$search}%")
                        ->orWhereHas('media', fn (Builder $query) => $query
                            ->where('name', 'like', "%{$search}%")
                            ->orWhere('file_name', 'like', "%{$search}%"));
                })
            )
            ->when(
                $filters['type'] ?? null,
                fn (Builder $query, string $type) => $query->whereHas(
                    'media',
                    fn (Builder $query) => $type === 'image'
                        ? $query->where('mime_type', 'like', 'image/%')
                        : $query->where('mime_type', 'not like', 'image/%')
                )
            )
            ->orderBy($filters['sort'] ?? 'created_at', $filters['direction'] ?? 'desc');

        $items = apply_filters('media.query', $query, $filters)
            ->paginate((int) ($filters['per_page'] ?? 24));

        return MediaResource::collection($items);
    }

    public function store(StoreMediaRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $files = $request->file('files') ?? array_filter([$request->file('file')]);

        foreach ($files as $file) {
            $item = new MediaItem([
                'title' => $data['title'] ?? null,
                'alt' => $data['alt'] ?? null,
                'caption' => $data['caption'] ?? null,
                'description' => $data['description'] ?? null,
                'uploaded_by' => $request->user()->getKey(),
            ]);

            $item->save();

            MediaItem::storeDimensions($item->addMedia($file)->toMediaCollection('default'));

            do_action('media.uploaded', $item);
        }

        return back()->with('success', __('admin.media.notices.uploaded'));
    }

    /**
     * Receive one chunk of an upload started by the admin UI.
     */
    public function storeChunk(StoreMediaChunkRequest $request): JsonResponse
    {
        $data = $request->validated();

        $item = $this->chunkedUpload($request, $data['upload_id'])->receive(
            $request->file('chunk'),
            (int) $data['chunk_index'],
            (int) $data['total_chunks'],
            (int) $data['file_size'],
            basename(str_replace('\\', '/', $data['file_name'])),
        );

        return response()->json([
            'done' => $item !== null,
            'data' => $item === null ? null : MediaResource::make($item)->resolve(),
        ]);
    }

    public function destroyChunk(Request $request, string $uploadId): JsonResponse
    {
        $this->chunkedUpload($request, $uploadId)->discard();

        return response()->json(status: 204);
    }

    public function update(UpdateMediaRequest $request, MediaItem $media): RedirectResponse
    {
        $media->update($request->validated());

        do_action('media.updated', $media);

        return back()->with('success', __('admin.media.notices.updated'));
    }

    public function destroy(MediaItem $media): RedirectResponse
    {
        $media->delete();

        do_action('media.deleted', $media);

        return back()->with('success', __('admin.media.notices.deleted'));
    }

    public function bulkDestroy(BulkDestroyMediaRequest $request): RedirectResponse
    {
        // Delete one by one so the media library removes the files.
        MediaItem::query()->findMany($request->validated('ids'))->each(function (MediaItem $item): void {
            $item->delete();

            do_action('media.deleted', $item);
        });

        return back()->with('success', __('admin.media.notices.deleted'));
    }

    protected function chunkedUpload(Request $request, string $uploadId): ChunkedMediaUpload
    {
        return new ChunkedMediaUpload((string) $request->user()->getKey(), $uploadId);
    }
}

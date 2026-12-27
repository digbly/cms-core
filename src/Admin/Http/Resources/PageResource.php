<?php

namespace Digbly\Core\Admin\Http\Resources;

use Digbly\Core\Models\Pages\Page;
use Digbly\Core\Models\Pages\PageTranslation;
use Digbly\Core\Support\HtmlSanitizer;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use OpenApi\Attributes as OA;

/**
 * @property-read Page $resource
 */
#[OA\Schema(
    schema: __CLASS__,
    required: ['id', 'title', 'slug'],
    properties: [
        new OA\Property(property: 'id', type: 'string', format: 'uuid'),
        new OA\Property(property: 'title', type: 'string'),
        new OA\Property(property: 'slug', type: 'string'),
        new OA\Property(property: 'content', type: 'string', nullable: true),
        new OA\Property(property: 'description', type: 'string', nullable: true),
        new OA\Property(property: 'status', type: 'string', example: 'published'),
        new OA\Property(property: 'template', type: 'string', nullable: true),
        new OA\Property(property: 'translations', type: 'array', items: new OA\Items(type: 'object')),
        new OA\Property(property: 'blocks', type: 'object', additionalProperties: true),
        new OA\Property(property: 'created_at', type: 'string', format: 'date-time'),
    ]
)]
class PageResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $content = $this->resource->content;

        return [
            'id' => $this->resource->id,
            'title' => $this->resource->title,
            'slug' => $this->resource->slug,
            'content' => $content === null ? null : app(HtmlSanitizer::class)->sanitize($content),
            'description' => $this->resource->description,
            'status' => $this->resource->status?->value,
            'template' => $this->resource->template,
            'translations' => $this->whenLoaded('translations', fn (): array => $this->resource->translations
                ->map(fn (PageTranslation $translation): array => [
                    'locale' => $translation->locale,
                    'title' => $translation->title,
                    'slug' => $translation->slug,
                    'content' => $translation->content === null
                        ? null
                        : app(HtmlSanitizer::class)->sanitize($translation->content),
                    'description' => $translation->description,
                ])
                ->values()
                ->all()),
            'created_at' => $this->resource->created_at?->toIso8601String(),
        ];
    }
}

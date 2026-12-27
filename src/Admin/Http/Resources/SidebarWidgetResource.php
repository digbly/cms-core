<?php

namespace Digbly\Core\Admin\Http\Resources;

use Digbly\Core\Contracts\Widget as WidgetContract;
use Digbly\Core\Models\ThemeSidebar;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use OpenApi\Attributes as OA;

/**
 * @property-read ThemeSidebar $resource
 */
#[OA\Schema(
    schema: __CLASS__,
    required: ['id', 'widget', 'label'],
    properties: [
        new OA\Property(property: 'id', type: 'string', format: 'uuid', nullable: true),
        new OA\Property(property: 'widget', type: 'string', example: 'recent-posts'),
        new OA\Property(property: 'label', type: 'string', example: 'Recent posts'),
        new OA\Property(property: 'data', type: 'object', additionalProperties: true),
        new OA\Property(property: 'translations', type: 'object', additionalProperties: true),
    ]
)]
class SidebarWidgetResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $widget = app(WidgetContract::class)->get((string) $this->resource->widget);
        $content = $this->resource->editableContent($widget?->translatable ?? ThemeSidebar::DEFAULT_TRANSLATABLE);

        return [
            'id' => $this->resource->id,
            'widget' => $this->resource->widget,
            ...$content,
            'label' => $content['label'] ?: ($widget?->label ?? $this->resource->widget),
        ];
    }
}

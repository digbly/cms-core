<?php

namespace Digbly\Core\Support\Entities;

use Closure;
use Digbly\Core\Models\Pages\PageBlock as PageBlockModel;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Str;

class PageBlock
{
    public string $label;

    public ?string $form = null;

    public ?string $view = null;

    /**
     * Optional frontend component key kept for backwards compatibility.
     */
    public ?string $component = null;

    /**
     * Keys of `data` that hold text translated per language.
     *
     * @var list<string>
     */
    public array $translatable = PageBlockModel::DEFAULT_TRANSLATABLE;

    /**
     * Optional resolver that turns the stored settings into frontend data.
     *
     * @var (Closure(PageBlockModel, array<string, mixed>): array<string, mixed>)|null
     */
    protected ?Closure $dataResolver = null;

    public function __construct(public string $key, protected array $options = [])
    {
        $this->label = $options['label'] ?? Str::headline($key);
        $this->form = $options['form'] ?? null;
        $this->view = $options['view'] ?? null;
        $this->component = $options['component'] ?? null;
        $this->translatable = $options['translatable'] ?? $this->translatable;
        $this->dataResolver = isset($options['data']) && $options['data'] instanceof Closure
            ? $options['data']
            : null;
    }

    public function get(string $key, mixed $default = null): mixed
    {
        return $this->{$key} ?? $default;
    }

    public function form(array $data = []): ?View
    {
        if ($this->form === null || ! view()->exists($this->form)) {
            return null;
        }

        return view($this->form, [
            'name' => $data['name'] ?? null,
            'data' => $data,
        ]);
    }

    public function view(PageBlockModel $block): ?View
    {
        if ($this->view === null || ! view()->exists($this->view)) {
            return null;
        }

        $localized = clone $block;
        $localized->data = $block->localizedData($this->translatable);

        return view($this->view, ['block' => $localized]);
    }

    /**
     * Resolve the block into the payload a theme view consumes.
     *
     * @return array{key: string, label: string, component: string|null, view: string|null, data: array<string, mixed>}
     */
    public function resolve(PageBlockModel $block): array
    {
        $data = $block->localizedData($this->translatable);

        if ($this->dataResolver !== null) {
            $data = array_merge($data, ($this->dataResolver)($block, $data));
        }

        return [
            'key' => $this->key,
            'label' => $block->localizedLabel() ?: $this->label,
            'component' => $this->component,
            'view' => $this->view,
            'data' => $data,
        ];
    }
}

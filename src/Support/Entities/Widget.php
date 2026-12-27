<?php

namespace Digbly\Core\Support\Entities;

use Closure;
use Digbly\Core\Models\ThemeSidebar;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Str;

class Widget
{
    public string $label;

    public ?string $description = null;

    public ?string $view = null;

    /**
     * Optional frontend component key kept for backwards compatibility.
     */
    public ?string $component = null;

    /**
     * Sidebar keys this widget may be attached to. An empty list allows any.
     *
     * @var array<int, string>
     */
    public array $only = [];

    /**
     * Default settings used to render the widget before it is configured.
     *
     * @var array<string, mixed>
     */
    public array $defaults = [];

    /**
     * Keys of `data` that hold text translated per language.
     *
     * @var list<string>
     */
    public array $translatable = ThemeSidebar::DEFAULT_TRANSLATABLE;

    /**
     * Optional resolver that turns the stored settings into frontend data.
     *
     * @var (Closure(ThemeSidebar, array<string, mixed>): array<string, mixed>)|null
     */
    protected ?Closure $dataResolver = null;

    public function __construct(protected string $key, protected array $options = [])
    {
        $this->label = $options['label'] ?? Str::headline($key);
        $this->description = $options['description'] ?? null;
        $this->view = $options['view'] ?? null;
        $this->component = $options['component'] ?? null;
        $this->only = $options['only'] ?? [];
        $this->defaults = $options['defaults'] ?? [];
        $this->translatable = $options['translatable'] ?? $this->translatable;
        $this->dataResolver = isset($options['data']) && $options['data'] instanceof Closure
            ? $options['data']
            : null;
    }

    public function getKey(): string
    {
        return $this->key;
    }

    public function get(string $key, mixed $default = null): mixed
    {
        return $this->{$key} ?? $default;
    }

    public function supports(string $sidebar): bool
    {
        return $this->only === [] || in_array($sidebar, $this->only, true);
    }

    public function render(ThemeSidebar $sidebar): View|string
    {
        if ($this->view === null) {
            return '';
        }

        return view($this->view, [
            'widget' => $this,
            'sidebar' => $sidebar,
            'data' => $sidebar->localizedData($this->translatable),
        ]);
    }

    /**
     * Resolve the widget into the payload a theme view consumes.
     *
     * @return array{key: string, label: string, component: string|null, view: string|null, data: array<string, mixed>}
     */
    public function resolve(ThemeSidebar $sidebar): array
    {
        $data = array_merge($this->defaults, $sidebar->localizedData($this->translatable));

        if ($this->dataResolver !== null) {
            $data = array_merge($data, ($this->dataResolver)($sidebar, $data));
        }

        return [
            'key' => $this->key,
            'label' => $sidebar->localizedLabel() ?: $this->label,
            'component' => $this->component,
            'view' => $this->view,
            'data' => $data,
        ];
    }
}

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The core models moved from App\Models to Digbly\Core\Models, so the class
 * names stored in polymorphic columns have to follow.
 */
return new class extends Migration
{
    /**
     * @var array<string, string>
     */
    private const COLUMNS = [
        'media' => 'model_type',
        'menu_items' => 'menuable_type',
    ];

    /**
     * @var list<string>
     */
    private const MODELS = [
        'MediaItem',
        'Menus\Menu',
        'Menus\MenuItem',
        'Pages\Page',
        'Pages\PageBlock',
    ];

    public function up(): void
    {
        $this->rename('App\Models\\', 'Digbly\Core\Models\\');
    }

    public function down(): void
    {
        $this->rename('Digbly\Core\Models\\', 'App\Models\\');
    }

    private function rename(string $from, string $to): void
    {
        foreach (self::COLUMNS as $table => $column) {
            foreach (self::MODELS as $model) {
                DB::table($table)->where($column, $from.$model)->update([$column => $to.$model]);
            }
        }
    }
};

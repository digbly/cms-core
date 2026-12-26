<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The Admin, Auth and Blog modules moved from Modules\* into Digbly\Core, so
 * the class names stored in polymorphic columns have to follow.
 */
return new class extends Migration
{
    /**
     * @var array<string, string>
     */
    private const MODELS = [
        'Modules\Auth\Models\User' => 'Digbly\Core\Auth\Models\User',
        'Modules\Auth\Models\OAuthClient' => 'Digbly\Core\Auth\Models\OAuthClient',
        'Modules\Auth\Models\UserSocialConnection' => 'Digbly\Core\Auth\Models\UserSocialConnection',
        'Modules\Blog\Models\Category' => 'Digbly\Core\Blog\Models\Category',
        'Modules\Blog\Models\CategoryTranslation' => 'Digbly\Core\Blog\Models\CategoryTranslation',
        'Modules\Blog\Models\Comment' => 'Digbly\Core\Blog\Models\Comment',
        'Modules\Blog\Models\Post' => 'Digbly\Core\Blog\Models\Post',
        'Modules\Blog\Models\PostTranslation' => 'Digbly\Core\Blog\Models\PostTranslation',
    ];

    public function up(): void
    {
        $this->rename(self::MODELS);
    }

    public function down(): void
    {
        $this->rename(array_flip(self::MODELS));
    }

    /**
     * @param  array<string, string>  $models
     */
    private function rename(array $models): void
    {
        $permissionTables = config('permission.table_names');

        $columns = [
            ['media', 'model_type'],
            ['menu_items', 'menuable_type'],
            [$permissionTables['model_has_roles'], 'model_type'],
            [$permissionTables['model_has_permissions'], 'model_type'],
            ['oauth_clients', 'owner_type'],
            ['activity_log', 'subject_type'],
            ['activity_log', 'causer_type'],
        ];

        foreach ($columns as [$table, $column]) {
            if (! Schema::hasColumn($table, $column)) {
                continue;
            }

            foreach ($models as $from => $to) {
                DB::table($table)->where($column, $from)->update([$column => $to]);
            }
        }
    }
};

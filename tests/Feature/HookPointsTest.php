<?php

namespace Digbly\Core\Tests\Feature;

use Digbly\Core\Admin\Enums\UserPermission;
use Digbly\Core\Auth\Models\User;
use Digbly\Core\Blog\Models\Category;
use Digbly\Core\Blog\Models\Comment;
use Digbly\Core\Blog\Models\Post;
use Digbly\Core\Models\MediaItem;
use Digbly\Core\Models\Menus\Menu;
use Digbly\Core\Models\Pages\Page;
use Digbly\Core\Models\Role;
use Digbly\Core\Tests\FeatureTestCase;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class HookPointsTest extends FeatureTestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake(config('media-library.disk_name'));
        $this->withoutVite();
        $this->artisan('permission:generate');
    }

    protected function admin(): User
    {
        return User::factory()->create(['is_super_admin' => true]);
    }

    /**
     * @return array<string, mixed>
     */
    protected function pagePayload(): array
    {
        return ['translations' => ['en' => ['title' => 'About', 'slug' => 'about', 'content' => '<p>Hello</p>']]];
    }

    public function test_modules_can_add_rules_change_data_and_react_to_a_saved_page(): void
    {
        add_filter('page.rules', fn (array $rules): array => $rules + ['subtitle' => ['required', 'string']]);
        add_filter('page.data', fn (array $data): array => array_replace_recursive(
            $data,
            ['translations' => ['en' => ['title' => 'Filtered']]]
        ));

        $saved = [];
        add_action('page.created', function (Page $page, array $data) use (&$saved): void {
            $saved = $data;
        });

        $this->actingAs($this->admin(), 'web')
            ->post('/admin/pages', $this->pagePayload())
            ->assertSessionHasErrors('subtitle');

        $this->actingAs($this->admin(), 'web')
            ->post('/admin/pages', $this->pagePayload() + ['subtitle' => 'Team'])
            ->assertSessionHasNoErrors();

        $this->assertSame('Team', $saved['subtitle']);
        $this->assertDatabaseHas('page_translations', ['title' => 'Filtered']);
    }

    public function test_filtered_content_is_still_sanitized(): void
    {
        add_filter('page.data', fn (array $data): array => array_replace_recursive(
            $data,
            ['translations' => ['en' => ['content' => '<p>Ok</p><script>x()</script>']]]
        ));

        $this->actingAs($this->admin(), 'web')->post('/admin/pages', $this->pagePayload());

        $this->assertDatabaseMissing('page_translations', ['content' => '<p>Ok</p><script>x()</script>']);
        $this->assertDatabaseCount('page_translations', 1);
    }

    public function test_a_failing_action_rolls_the_page_back(): void
    {
        add_action('page.created', fn () => throw new RuntimeException('broken'));

        $this->actingAs($this->admin(), 'web')
            ->post('/admin/pages', $this->pagePayload())
            ->assertServerError();

        $this->assertDatabaseCount('pages', 0);
    }

    public function test_modules_can_print_into_views_and_change_the_admin_menu(): void
    {
        add_action('admin.head', function (): void {
            echo '<meta name="hooked-head">';
        });
        add_action('admin.pages.form', function (?array $page): void {
            echo '<input name="subtitle">';
        });
        add_filter('admin.menu', fn (Collection $menu): Collection => $menu->push([
            'key' => 'reports',
            'label' => 'Hooked reports',
            'to' => '/reports',
        ]));

        $this->actingAs($this->admin(), 'web')
            ->get('/admin/pages/create')
            ->assertOk()
            ->assertSee('<meta name="hooked-head">', false)
            ->assertSee('<input name="subtitle">', false)
            ->assertSee('Hooked reports');
    }

    public function test_public_registration_cannot_grant_super_admin(): void
    {
        add_filter('auth.register.data', fn (array $data): array => $data + ['is_super_admin' => true]);

        $this->post('/register', [
            'name' => 'Jane',
            'email' => 'jane@example.com',
            'password' => 'Secret123!',
            'password_confirmation' => 'Secret123!',
        ])->assertSessionHasNoErrors();

        $this->assertFalse(User::query()->where('email', 'jane@example.com')->firstOrFail()->isSuperAdmin());
    }

    public function test_a_failing_post_listener_keeps_the_thumbnail_file(): void
    {
        $post = Post::create(['status' => 'draft', 'user_id' => $this->admin()->getKey()]);
        $media = $post->addMedia(UploadedFile::fake()->image('a.jpg'))->toMediaCollection('thumb');

        add_action('post.updated', fn () => throw new RuntimeException('broken'));
        add_action('post.deleted', fn () => throw new RuntimeException('broken'));

        // The change is already committed, so row and file stay consistent.
        $this->actingAs($this->admin(), 'web')
            ->put(route('admin.blog.posts.update', $post), ['remove_thumb' => '1'])
            ->assertServerError();

        $this->assertSame(0, $post->media()->count());
        Storage::disk($media->disk)->assertMissing($media->getPathRelativeToRoot());

        $this->actingAs($this->admin(), 'web')
            ->delete(route('admin.blog.posts.destroy', $post))
            ->assertServerError();

        $this->assertDatabaseMissing('posts', ['id' => $post->getKey()]);
    }

    public function test_filtered_post_data_is_applied_on_update(): void
    {
        $category = Category::create([]);
        $post = Post::create(['status' => 'draft', 'user_id' => $this->admin()->getKey()]);

        add_filter('post.data', fn (array $data): array => ['categories' => [$category->getKey()]] + $data);

        $this->actingAs($this->admin(), 'web')
            ->put(route('admin.blog.posts.update', $post), ['status' => 'draft'])
            ->assertSessionHasNoErrors();

        $this->assertSame([$category->getKey()], $post->categories()->pluck('post_categories.id')->all());
    }

    public function test_a_filter_may_remove_keys_from_update_data(): void
    {
        $category = Category::create(['is_home' => true]);
        $author = $this->admin();
        $post = Post::create(['status' => 'draft', 'user_id' => $author->getKey()]);

        add_filter('post.data', fn (array $data): array => Arr::except($data, 'user_id'));
        add_filter('category.data', fn (array $data): array => Arr::except($data, 'is_home'));

        $this->actingAs($this->admin(), 'web')
            ->put(route('admin.blog.posts.update', $post), ['user_id' => $this->admin()->getKey()])
            ->assertRedirect();
        $this->actingAs($this->admin(), 'web')
            ->put(route('admin.blog.categories.update', $category), ['is_home' => '0'])
            ->assertRedirect();

        $this->assertSame($author->getKey(), $post->fresh()->user_id);
        $this->assertTrue((bool) $category->fresh()->is_home);
    }

    public function test_filtered_user_data_cannot_bypass_the_super_admin_check(): void
    {
        $role = Role::findOrCreate('manager', 'api');
        $role->syncPermissions([UserPermission::Manage->value]);
        $manager = User::factory()->create();
        $manager->assignRole($role);
        $target = User::factory()->create();

        add_filter('user.data', fn (array $data): array => ['is_super_admin' => true] + $data);

        $this->actingAs($manager, 'web')
            ->put(route('admin.users.update', $target), ['name' => 'New', 'email' => $target->email])
            ->assertSessionHasErrors('is_super_admin');

        $this->assertFalse($target->fresh()->isSuperAdmin());
    }

    public function test_the_view_directive_leaves_alpine_action_events_alone(): void
    {
        $markup = '<div @action="save()" @action.window="save()"></div>';

        $this->assertSame($markup, Blade::compileString($markup));
    }

    public function test_post_category_and_comment_hooks_fire(): void
    {
        $fired = $this->record([
            'post.created', 'category.created', 'category.updated', 'category.deleted',
            'comment.updated', 'comment.deleted',
        ]);
        $admin = $this->admin();
        $translation = ['locale' => 'en', 'title' => 'Hello', 'name' => 'Hello', 'slug' => 'hello'];

        $this->actingAs($admin, 'web')
            ->post(route('admin.blog.posts.store'), ['status' => 'draft', 'translations' => [$translation]])
            ->assertSessionHasNoErrors();
        $this->actingAs($admin, 'web')
            ->post(route('admin.blog.categories.store'), ['translations' => [$translation]])
            ->assertSessionHasNoErrors();

        $category = Category::query()->firstOrFail();
        $comment = Comment::factory()->pending()->create();

        $this->actingAs($admin, 'web')->put(route('admin.blog.categories.update', $category), []);
        $this->actingAs($admin, 'web')->delete(route('admin.blog.categories.destroy', $category));
        $this->actingAs($admin, 'web')->put(route('admin.blog.comments.update', $comment), ['status' => 'approved']);
        $this->actingAs($admin, 'web')->delete(route('admin.blog.comments.destroy', $comment));

        $this->assertSame([
            'post.created', 'category.created', 'category.updated', 'category.deleted',
            'comment.updated', 'comment.deleted',
        ], $fired->all());
    }

    public function test_user_hooks_fire_and_filter_the_list(): void
    {
        $fired = $this->record(['user.created', 'user.deleted', 'user.restored']);
        $admin = $this->admin();

        $this->actingAs($admin, 'web')->post(route('admin.users.store'), [
            'name' => 'Jane',
            'email' => 'jane@example.com',
            'password' => 'Secret123!',
            'password_confirmation' => 'Secret123!',
        ])->assertSessionHasNoErrors();

        $user = User::query()->where('email', 'jane@example.com')->firstOrFail();

        $this->actingAs($admin, 'web')->delete(route('admin.users.destroy', $user));
        $this->actingAs($admin, 'web')->post(route('admin.users.restore', $user->getKey()));

        add_filter('user.query', fn (Builder $query): Builder => $query->where('email', $user->email));

        $this->actingAs($admin, 'web')
            ->get(route('admin.users.index'))
            ->assertViewHas('users', fn ($users): bool => $users->total() === 1);

        $this->assertSame(['user.created', 'user.deleted', 'user.restored'], $fired->all());
    }

    public function test_media_hooks_fire_and_filter_the_library(): void
    {
        $fired = $this->record(['media.uploaded', 'media.updated', 'media.deleted']);
        $admin = $this->admin();

        $this->actingAs($admin, 'web')
            ->post(route('admin.media.store'), ['files' => [UploadedFile::fake()->image('photo.jpg')]]);

        $item = MediaItem::query()->firstOrFail();

        $this->actingAs($admin, 'web')->put(route('admin.media.update', $item), ['title' => 'Renamed']);

        add_filter('media.query', fn (Builder $query): Builder => $query->whereKey('missing'));

        $this->actingAs($admin, 'web')->getJson(route('admin.media.list'))->assertJsonCount(0, 'data');
        $this->actingAs($admin, 'web')->delete(route('admin.media.bulk-destroy'), ['ids' => [$item->getKey()]]);

        $this->assertSame(['media.uploaded', 'media.updated', 'media.deleted'], $fired->all());
    }

    public function test_menu_hooks_fire_and_filter_the_items(): void
    {
        $fired = $this->record(['menu.created', 'menu.updated', 'menu.deleted']);
        $admin = $this->admin();

        add_filter('menu.items', fn (array $items): array => [...$items, ['label' => 'Added', 'link' => '/added']]);

        $this->actingAs($admin, 'web')->post(route('admin.menus.store'), ['name' => 'Main']);

        $menu = Menu::query()->firstOrFail();

        $this->actingAs($admin, 'web')->put(route('admin.menus.update', $menu), [
            'name' => 'Main',
            'content' => json_encode([['label' => 'Home', 'link' => '/']]),
            'locale' => 'en',
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('menu_items', ['link' => '/added']);

        $this->actingAs($admin, 'web')->delete(route('admin.menus.destroy', $menu));

        $this->assertSame(['menu.created', 'menu.updated', 'menu.deleted'], $fired->all());
    }

    public function test_settings_can_be_extended_by_hooks(): void
    {
        add_filter('settings.rules', fn (array $rules): array => $rules + ['module_key' => ['nullable', 'string']]);
        add_filter('settings.data', fn (array $data): array => ['sitename' => 'Filtered'] + $data);

        $saved = [];
        add_action('settings.saved', function (array $data) use (&$saved): void {
            $saved = $data;
        });

        $this->actingAs($this->admin(), 'web')
            ->put(route('admin.settings.update'), ['sitename' => 'Typed', 'module_key' => 'abc'])
            ->assertSessionHasNoErrors();

        $this->assertSame('Filtered', setting('sitename'));
        $this->assertSame('abc', $saved['module_key']);
    }

    public function test_auth_hooks_fire(): void
    {
        $fired = $this->record(['auth.login', 'auth.profile.updated', 'auth.logout']);
        $user = User::factory()->create(['password' => 'Secret123!']);

        $this->post('/login', ['email' => $user->email, 'password' => 'Secret123!']);
        $this->post('/profile', ['name' => 'Renamed']);
        $this->post('/logout');

        $this->assertSame(['auth.login', 'auth.profile.updated', 'auth.logout'], $fired->all());
    }

    /**
     * Collect the names of the given actions in the order they run.
     *
     * @param  list<string>  $hooks
     * @return Collection<int, string>
     */
    protected function record(array $hooks): Collection
    {
        $fired = new Collection;

        foreach ($hooks as $hook) {
            add_action($hook, fn () => $fired->push($hook));
        }

        return $fired;
    }
}

<?php

namespace Digbly\Core\Blog\Providers;

use Digbly\Core\Blog\Enums\Permission;
use Digbly\Core\Blog\Models\Category;
use Digbly\Core\Blog\Models\CategoryTranslation;
use Digbly\Core\Blog\Models\Post;
use Digbly\Core\Blog\Models\PostTranslation;
use Digbly\Core\Facades\AdminTranslation;
use Digbly\Core\Facades\Menu;
use Digbly\Core\Facades\MenuBox;
use Digbly\Core\Facades\Sitemap;
use Digbly\Core\Support\MenuRepository;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class BlogServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $root = dirname(__DIR__, 3);

        $this->loadViewsFrom($root.'/resources/blog/views', 'blog');
        $this->loadTranslationsFrom($root.'/resources/blog/lang');

        Route::middleware('web')->group(fn () => $this->loadRoutesFrom($root.'/routes/blog.php'));

        $this->registerNavigation();
        $this->registerMenuBoxes();
        $this->registerAdminTranslations();
        $this->registerSitemaps();
    }

    /**
     * Register the blog content sources that contribute URLs to the sitemap.
     */
    protected function registerSitemaps(): void
    {
        Sitemap::register('post-categories', CategoryTranslation::class);
        Sitemap::register('posts', PostTranslation::class);
    }

    /**
     * Register the admin translation directory owned by this feature.
     */
    protected function registerAdminTranslations(): void
    {
        AdminTranslation::make('blog', fn (): array => [
            'path' => dirname(__DIR__, 3).'/resources/blog/lang',
        ]);
    }

    /**
     * Register the admin SPA sidebar items owned by this feature.
     */
    protected function registerNavigation(): void
    {
        $position = MenuRepository::POSITION_ADMIN;

        Menu::make('blog', fn () => [
            'label' => __('blog.nav.blog'),
            'icon' => 'book-open',
            'position' => $position,
            'priority' => 20,
        ]);

        Menu::make('blog-posts', fn () => [
            'label' => __('blog.nav.blogPosts'),
            'to' => '/blog/posts',
            'icon' => 'newspaper',
            'permission' => Permission::PostsView->value,
            'parent' => 'blog',
            'position' => $position,
            'priority' => 10,
        ]);

        Menu::make('blog-categories', fn () => [
            'label' => __('blog.nav.blogCategories'),
            'to' => '/blog/categories',
            'icon' => 'folder-tree',
            'permission' => Permission::CategoriesView->value,
            'parent' => 'blog',
            'position' => $position,
            'priority' => 20,
        ]);

        Menu::make('blog-comments', fn () => [
            'label' => __('blog.nav.blogComments'),
            'to' => '/blog/comments',
            'icon' => 'message-square',
            'permission' => Permission::CommentsView->value,
            'parent' => 'blog',
            'position' => $position,
            'priority' => 30,
        ]);
    }

    /**
     * Register the content sources the menu builder can pull items from.
     */
    protected function registerMenuBoxes(): void
    {
        MenuBox::make('posts', Post::class, fn () => [
            'label' => __('blog.nav.blogPosts'),
            'icon' => 'newspaper',
            'field' => 'title',
            'priority' => 10,
        ]);

        MenuBox::make('post-categories', Category::class, fn () => [
            'label' => __('blog.nav.blogCategories'),
            'icon' => 'folder-tree',
            'field' => 'name',
            'priority' => 20,
        ]);
    }
}

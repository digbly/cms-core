<?php

namespace Digbly\Core\Database\Factories\Blog;

use Digbly\Core\Blog\Enums\CommentStatus;
use Digbly\Core\Blog\Models\Comment;
use Digbly\Core\Blog\Models\Post;
use Illuminate\Database\Eloquent\Factories\Factory;

class CommentFactory extends Factory
{
    protected $model = Comment::class;

    public function definition(): array
    {
        return [
            'post_id' => Post::factory(),
            'parent_id' => null,
            'user_id' => null,
            'name' => $this->faker->name(),
            'email' => $this->faker->safeEmail(),
            'content' => $this->faker->paragraph(),
            'status' => CommentStatus::Approved,
        ];
    }

    public function pending(): static
    {
        return $this->state(fn (): array => ['status' => CommentStatus::Pending]);
    }
}

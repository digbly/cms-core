<?php

namespace Digbly\Core\Blog\Jobs;

use Digbly\Core\Blog\Models\Post;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Increment a post's view counter outside the request lifecycle so a heavily
 * read post does not issue a synchronous UPDATE on every page view.
 */
class IncrementPostViews implements ShouldQueue
{
    use Queueable;

    public function __construct(public string $postId) {}

    public function handle(): void
    {
        Post::query()->whereKey($this->postId)->increment('views');
    }
}

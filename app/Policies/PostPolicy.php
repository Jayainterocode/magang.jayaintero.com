<?php

namespace App\Policies;

use App\Models\Post;
use App\Models\User;

/**
 * Admins and editors handle every article. Interns write their own
 * articles and can change them only until they are published.
 */
class PostPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, Post $post): bool
    {
        return $user->isContentManager() || $this->isOwnUnpublishedArticle($user, $post);
    }

    public function delete(User $user, Post $post): bool
    {
        return $user->isContentManager() || $this->isOwnUnpublishedArticle($user, $post);
    }

    public function publish(User $user): bool
    {
        return $user->isContentManager();
    }

    private function isOwnUnpublishedArticle(User $user, Post $post): bool
    {
        return $user->isIntern() && $post->user_id === $user->id && ! $post->isPublished();
    }
}

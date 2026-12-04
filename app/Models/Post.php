<?php

namespace App\Models;

use App\Enums\PostStatus;
use App\Models\Concerns\HasUniqueSlug;
use Database\Factories\PostFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

#[Fillable(['user_id', 'title', 'slug', 'category', 'excerpt', 'body', 'custom_html', 'cover_image', 'cover_image_alt', 'published_at', 'submitted_at', 'review_note'])]
class Post extends Model
{
    /** @use HasFactory<PostFactory> */
    use HasFactory, HasUniqueSlug;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'published_at' => 'datetime',
            'submitted_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    #[Scope]
    protected function published(Builder $query): void
    {
        $query->whereNotNull('published_at')->where('published_at', '<=', now());
    }

    /**
     * Narrow the query to articles in one review status.
     */
    #[Scope]
    protected function withStatus(Builder $query, PostStatus $status): void
    {
        if ($status === PostStatus::Published) {
            $query->published();

            return;
        }

        $query->where(fn (Builder $query) => $query->whereNull('published_at')->orWhere('published_at', '>', now()));

        match ($status) {
            PostStatus::InReview => $query->whereNotNull('submitted_at'),
            PostStatus::NeedsRevision => $query->whereNull('submitted_at')->whereNotNull('review_note'),
            PostStatus::Draft => $query->whereNull('submitted_at')->whereNull('review_note'),
        };
    }

    public function status(): PostStatus
    {
        return match (true) {
            $this->isPublished() => PostStatus::Published,
            $this->submitted_at !== null => PostStatus::InReview,
            filled($this->review_note) => PostStatus::NeedsRevision,
            default => PostStatus::Draft,
        };
    }

    public function isPublished(): bool
    {
        return $this->published_at !== null && $this->published_at->lte(now());
    }

    public function coverImageUrl(): ?string
    {
        return $this->cover_image ? Storage::disk('public')->url($this->cover_image) : null;
    }
}

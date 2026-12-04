<?php

namespace App\Models;

use App\Models\Concerns\HasUniqueSlug;
use Database\Factories\PageFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Website pages. Fixed pages (home, about) are addressed by `key` and their
 * defaults live in PageSeeder. Pages made from the admin CMS have no key and
 * are served at /halaman/{slug}.
 */
#[Fillable(['key', 'slug', 'title', 'intro', 'body', 'custom_html', 'is_published', 'show_in_menu'])]
class Page extends Model
{
    /** @use HasFactory<PageFactory> */
    use HasFactory, HasUniqueSlug;

    public const Keys = [
        'home' => 'Beranda',
        'about' => 'Tentang Magang',
    ];

    /**
     * Only CMS pages get a slug; fixed pages are reached through their own routes.
     */
    public static function bootHasUniqueSlug(): void
    {
        static::creating(function (self $page): void {
            if ($page->key === null && blank($page->slug)) {
                $page->slug = static::uniqueSlugFor($page->title);
            }
        });
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_published' => 'boolean',
            'show_in_menu' => 'boolean',
        ];
    }

    public static function forKey(string $key): self
    {
        return static::query()->where('key', $key)->firstOrNew(
            ['key' => $key],
            ['title' => self::Keys[$key] ?? $key, 'intro' => null, 'body' => ''],
        );
    }

    /**
     * Pages made from the admin CMS, as opposed to the fixed home and about pages.
     */
    #[Scope]
    protected function custom(Builder $query): void
    {
        $query->whereNull('key');
    }

    #[Scope]
    protected function published(Builder $query): void
    {
        $query->where('is_published', true);
    }

    public function isCustom(): bool
    {
        return $this->key === null;
    }

    /**
     * @return list<array{title: string, href: string}>
     */
    public static function menuLinks(): array
    {
        return static::query()
            ->custom()
            ->published()
            ->where('show_in_menu', true)
            ->orderBy('title')
            ->get(['title', 'slug'])
            ->map(fn (self $page): array => ['title' => $page->title, 'href' => "/halaman/{$page->slug}"])
            ->all();
    }
}

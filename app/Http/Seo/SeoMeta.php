<?php

namespace App\Http\Seo;

use App\Models\Post;
use App\Models\Program;
use App\Models\Setting;
use Illuminate\Support\Str;

/**
 * Search and social meta tags for one public page, printed by the root Blade view
 * so crawlers see them without running JavaScript.
 */
final readonly class SeoMeta
{
    public const SiteName = 'Magang Jaya Intero';

    public const OrganizationName = 'Jaya Intero';

    public string $description;

    /**
     * @param  list<array<string, mixed>>  $jsonLd
     */
    public function __construct(
        public string $title,
        string $description = '',
        public ?string $image = null,
        public string $type = 'website',
        public bool $indexable = true,
        public array $jsonLd = [],
    ) {
        $this->description = self::plainText($description, 160);
    }

    public static function forPost(Post $post): self
    {
        $canonical = route('posts.show', $post);
        $author = $post->author;

        return new self(
            title: $post->title,
            description: $post->excerpt,
            image: $post->coverImageUrl(),
            type: 'article',
            jsonLd: [
                [
                    '@context' => 'https://schema.org',
                    '@type' => 'BlogPosting',
                    'headline' => Str::limit($post->title, 107),
                    'description' => self::plainText($post->excerpt, 300),
                    'image' => array_values(array_filter([$post->coverImageUrl()])),
                    'datePublished' => $post->published_at?->toIso8601String(),
                    'dateModified' => $post->updated_at?->toIso8601String(),
                    'author' => $author === null
                        ? ['@type' => 'Organization', 'name' => self::OrganizationName, 'url' => route('home')]
                        : ['@type' => 'Person', 'name' => $author->name],
                    'publisher' => self::organization(),
                    'mainEntityOfPage' => $canonical,
                ],
                self::breadcrumbs([
                    'Beranda' => route('home'),
                    'Artikel' => route('posts.index'),
                    $post->title => $canonical,
                ]),
            ],
        );
    }

    public static function forProgram(Program $program): self
    {
        $jsonLd = [
            self::breadcrumbs([
                'Beranda' => route('home'),
                'Program' => route('programs.index'),
                $program->title => route('programs.show', $program),
            ]),
        ];

        // Google asks that postings no longer accepting applicants carry no JobPosting markup.
        if ($program->isAcceptingApplications()) {
            $jsonLd[] = array_filter([
                '@context' => 'https://schema.org',
                '@type' => 'JobPosting',
                'title' => $program->title,
                'description' => Str::safeMarkdown($program->description).Str::safeMarkdown($program->qualifications),
                'datePosted' => ($program->opens_at ?? $program->created_at)?->format('Y-m-d'),
                'validThrough' => $program->closes_at?->copy()->endOfDay()->toIso8601String(),
                'employmentType' => 'INTERN',
                'directApply' => true,
                'hiringOrganization' => [
                    '@type' => 'Organization',
                    'name' => self::OrganizationName,
                    'sameAs' => route('home'),
                    'logo' => asset('images/logo-tile.png'),
                ],
                'jobLocation' => [
                    '@type' => 'Place',
                    'address' => array_filter([
                        '@type' => 'PostalAddress',
                        'streetAddress' => Setting::value('contact_address'),
                        'addressLocality' => 'Medan',
                        'addressRegion' => 'Sumatera Utara',
                        'addressCountry' => 'ID',
                    ]),
                ],
            ], fn (mixed $value): bool => $value !== null);
        }

        return new self(title: $program->title, description: $program->summary, jsonLd: $jsonLd);
    }

    /**
     * @return array<string, mixed>
     */
    public static function organization(): array
    {
        $contact = Setting::contact();

        return array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'Organization',
            'name' => self::OrganizationName,
            'url' => route('home'),
            'logo' => asset('images/logo-tile.png'),
            'sameAs' => array_values(array_filter([$contact['instagram'], $contact['youtube']], fn (?string $url): bool => Str::startsWith((string) $url, 'http'))),
        ], fn (mixed $value): bool => $value !== []);
    }

    /**
     * @return array<string, mixed>
     */
    public static function website(): array
    {
        return [
            '@context' => 'https://schema.org',
            '@type' => 'WebSite',
            'name' => self::SiteName,
            'url' => route('home'),
        ];
    }

    public function fullTitle(): string
    {
        return $this->title === self::SiteName || Str::contains($this->title, self::SiteName)
            ? $this->title
            : "{$this->title} · ".self::SiteName;
    }

    /**
     * The current URL without query strings, except a page number above one,
     * so paginated lists stay distinct while tracking parameters collapse.
     */
    public function canonicalUrl(): string
    {
        $page = request()->integer('page');

        return url()->current().($page > 1 ? "?page={$page}" : '');
    }

    public function robots(): string
    {
        return $this->indexable ? 'index, follow, max-image-preview:large' : 'noindex, follow';
    }

    public function imageUrl(): string
    {
        return $this->image ?? asset('images/logo-tile.png');
    }

    /**
     * @param  array<string, string>  $trail  label => URL
     * @return array<string, mixed>
     */
    private static function breadcrumbs(array $trail): array
    {
        $position = 0;

        return [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => array_map(function (string $label, string $url) use (&$position): array {
                return ['@type' => 'ListItem', 'position' => ++$position, 'name' => $label, 'item' => $url];
            }, array_keys($trail), array_values($trail)),
        ];
    }

    private static function plainText(?string $text, int $maxLength): string
    {
        return Str::limit(Str::squish(strip_tags((string) $text)), $maxLength - 1, '…');
    }
}

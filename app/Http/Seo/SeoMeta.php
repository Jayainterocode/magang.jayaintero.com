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
        public int $page = 1,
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
                    ...($post->coverImageUrl() ? ['image' => [$post->coverImageUrl()]] : []),
                    'datePublished' => $post->published_at?->toIso8601String(),
                    'dateModified' => $post->updated_at?->toIso8601String(),
                    'author' => $author === null
                        ? ['@type' => 'Organization', 'name' => self::OrganizationName, 'url' => route('home')]
                        : ['@type' => 'Person', 'name' => $author->name],
                    'publisher' => self::organization(),
                    'mainEntityOfPage' => $canonical,
                ],
                self::breadcrumbs([
                    ['Beranda', route('home')],
                    ['Artikel', route('posts.index')],
                    [$post->title, $canonical],
                ]),
            ],
        );
    }

    public static function forProgram(Program $program): self
    {
        $jsonLd = [
            self::breadcrumbs([
                ['Beranda', route('home')],
                ['Program', route('programs.index')],
                [$program->title, route('programs.show', $program)],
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
     * The current URL without query strings. Paginated lists pass their page
     * number, so page two and beyond stay distinct while tracking parameters collapse.
     */
    public function canonicalUrl(): string
    {
        return url()->current().($this->page > 1 ? "?page={$this->page}" : '');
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
     * @param  list<array{0: string, 1: string}>  $trail  [label, URL] pairs, outermost first
     * @return array<string, mixed>
     */
    private static function breadcrumbs(array $trail): array
    {
        return [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => array_map(
                fn (array $crumb, int $index): array => ['@type' => 'ListItem', 'position' => $index + 1, 'name' => $crumb[0], 'item' => $crumb[1]],
                $trail,
                array_keys($trail),
            ),
        ];
    }

    /**
     * Admin-written text may be Markdown; render it first so no `##` or `**` reaches the snippet.
     */
    private static function plainText(?string $text, int $maxLength): string
    {
        return Str::limit(Str::squish(html_entity_decode(strip_tags(Str::safeMarkdown($text)), ENT_QUOTES | ENT_HTML5)), $maxLength - 1, '…');
    }
}

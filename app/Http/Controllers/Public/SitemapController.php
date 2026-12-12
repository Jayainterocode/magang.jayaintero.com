<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Page;
use App\Models\Post;
use App\Models\Program;
use Illuminate\Http\Response;

class SitemapController extends Controller
{
    /**
     * Canonical URLs of every indexable page. Google ignores priority and
     * changefreq, so only lastmod is given, and only where it is accurate.
     */
    public function sitemap(): Response
    {
        $staticPages = collect(['home', 'programs.index', 'posts.index', 'about', 'partners.index', 'faq', 'gallery', 'applications.create'])
            ->map(fn (string $routeName): array => ['loc' => route($routeName), 'lastmod' => null]);

        $programs = Program::query()
            ->published()
            ->get(['id', 'slug', 'updated_at'])
            ->map(fn (Program $program): array => ['loc' => route('programs.show', $program), 'lastmod' => $program->updated_at?->toAtomString()]);

        $posts = Post::query()
            ->published()
            ->latest('published_at')
            ->get(['id', 'slug', 'updated_at'])
            ->map(fn (Post $post): array => ['loc' => route('posts.show', $post), 'lastmod' => $post->updated_at?->toAtomString()]);

        $customPages = Page::query()
            ->custom()
            ->published()
            ->get(['id', 'slug', 'updated_at'])
            ->map(fn (Page $page): array => ['loc' => route('pages.show', $page), 'lastmod' => $page->updated_at?->toAtomString()]);

        return response()
            ->view('sitemap', ['urls' => $staticPages->concat($customPages)->concat($programs)->concat($posts)])
            ->header('Content-Type', 'application/xml; charset=UTF-8');
    }

    public function robots(): Response
    {
        $lines = [
            'User-agent: *',
            'Allow: /',
            '',
            'Sitemap: '.route('sitemap'),
        ];

        return response(implode("\n", $lines)."\n")
            ->header('Content-Type', 'text/plain; charset=UTF-8');
    }
}

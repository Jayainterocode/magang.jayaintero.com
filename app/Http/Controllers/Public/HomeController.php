<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Http\Seo\SeoMeta;
use App\Models\Page;
use App\Models\Partner;
use App\Models\Post;
use App\Models\Program;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class HomeController extends Controller
{
    public function __invoke(): Response
    {
        $page = Page::forKey('home');

        $openPrograms = Program::query()
            ->with('partner')
            ->withAcceptedCount()
            ->published()
            ->orderByDesc('opens_at')
            ->get()
            ->filter(fn (Program $program): bool => $program->isAcceptingApplications())
            ->take(3)
            ->map(fn (Program $program): array => $program->toCardArray())
            ->values();

        $latestPosts = Post::query()
            ->published()
            ->with('author.program:id,title')
            ->latest('published_at')
            ->limit(3)
            ->get()
            ->map(fn (Post $post): array => PostController::card($post));

        return Inertia::render('Public/Home', [
            'hero' => [
                'title' => $page->title,
                'intro' => $page->intro,
            ],
            'aboutHtml' => Str::safeMarkdown($page->body),
            'programs' => $openPrograms,
            'faqs' => FaqController::published(limit: 4),
            'gallery' => GalleryController::items(limit: 6),
            'posts' => $latestPosts,
            'partners' => Partner::forPublic(),
        ])->withViewData('seo', new SeoMeta(
            title: 'Program Magang Jaya Intero',
            description: 'Info dan pendaftaran magang Jaya Intero untuk siswa SMK dan mahasiswa: renovasi, interior, dan material bangunan di Medan.',
            jsonLd: [SeoMeta::website(), SeoMeta::organization()],
        ));
    }
}

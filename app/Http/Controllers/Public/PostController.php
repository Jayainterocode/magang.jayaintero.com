<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Http\Seo\SeoMeta;
use App\Models\Post;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class PostController extends Controller
{
    public function index(): Response
    {
        $posts = Post::query()
            ->published()
            ->with('author.program:id,title')
            ->latest('published_at')
            ->paginate(9)
            ->through(fn (Post $post): array => $this->card($post));

        abort_if($posts->currentPage() > max(1, $posts->lastPage()), 404);

        return Inertia::render('Public/Posts/Index', [
            'posts' => $posts,
        ])->withViewData('seo', new SeoMeta(
            title: $posts->currentPage() > 1 ? "Artikel — Halaman {$posts->currentPage()}" : 'Artikel',
            page: $posts->currentPage(),
            description: 'Kabar, pengumuman, dan cerita pengalaman peserta magang di Jaya Intero.',
        ));
    }

    public function show(Post $post): Response
    {
        abort_unless($post->isPublished(), 404);

        $post->load('author.program:id,title');

        return Inertia::render('Public/Posts/Show', [
            'post' => [
                ...$this->card($post),
                'body_html' => Str::safeMarkdown($post->body),
                'custom_html' => $post->custom_html,
            ],
        ])->withViewData('seo', SeoMeta::forPost($post));
    }

    /**
     * @return array{title: string, slug: string, category: string, excerpt: string, cover_image_url: ?string, cover_image_alt: ?string, published_at: ?string, author: ?array{name: string, role_label: string}}
     */
    public static function card(Post $post): array
    {
        $author = $post->author;

        return [
            'title' => $post->title,
            'slug' => $post->slug,
            'category' => $post->category,
            'excerpt' => $post->excerpt,
            'cover_image_url' => $post->coverImageUrl(),
            'cover_image_alt' => $post->cover_image_alt,
            'published_at' => $post->published_at?->translatedFormat('j F Y'),
            'author' => $author === null ? null : [
                'name' => $author->name,
                'role_label' => match (true) {
                    ! $author->isIntern() => 'Tim Jaya Intero',
                    $author->program !== null => "Peserta magang · {$author->program->title}",
                    default => 'Peserta magang',
                },
            ],
        ];
    }
}

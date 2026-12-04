<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PostStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\PostRequest;
use App\Models\Post;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class PostController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        $statusFilter = $user->isContentManager() ? PostStatus::tryFrom($request->string('status')->value()) : null;

        $posts = Post::query()
            ->with('author:id,name')
            ->when($user->isIntern(), fn ($query) => $query->whereBelongsTo($user, 'author'))
            ->when($statusFilter, fn ($query, PostStatus $status) => $query->withStatus($status))
            ->latest()
            ->paginate(20)
            ->withQueryString()
            ->through(fn (Post $post): array => [
                'id' => $post->id,
                'title' => $post->title,
                'slug' => $post->slug,
                'category' => $post->category,
                'author' => $post->author?->name,
                'status' => $post->status()->value,
                'status_label' => $post->status()->label(),
                'is_published' => $post->isPublished(),
                'published_at' => $post->published_at?->translatedFormat('j M Y'),
            ]);

        return Inertia::render('Admin/Posts/Index', [
            'posts' => $posts,
            'statusFilter' => $statusFilter?->value,
        ]);
    }

    public function create(Request $request): Response
    {
        $isIntern = $request->user()->isIntern();

        return Inertia::render('Admin/Posts/Form', [
            'post' => null,
            'canPublish' => $request->user()->can('publish', Post::class),
            'articleTemplate' => $isIntern ? self::articleTemplate() : null,
            'defaultCategory' => $isIntern ? 'Cerita Magang' : '',
            'canEmbedHtml' => $request->user()->can('manage-content'),
        ]);
    }

    public function store(PostRequest $request): RedirectResponse
    {
        Post::create([
            ...$request->safe()->only('title', 'category', 'excerpt', 'body', 'cover_image_alt'),
            ...$this->customHtmlAttributes($request),
            ...$this->reviewAttributes($request, null),
            'user_id' => $request->user()->id,
            'cover_image' => $request->file('cover_image')?->store('posts', 'public'),
        ]);

        return to_route('admin.posts.index')->with('status', 'Artikel berhasil ditambahkan.');
    }

    public function edit(Request $request, Post $post): Response
    {
        Gate::authorize('update', $post);

        return Inertia::render('Admin/Posts/Form', [
            'canPublish' => $request->user()->can('publish', Post::class),
            'articleTemplate' => null,
            'defaultCategory' => '',
            'canEmbedHtml' => $request->user()->can('manage-content'),
            'post' => [
                ...$post->only('id', 'title', 'slug', 'category', 'excerpt', 'body', 'custom_html', 'cover_image_alt', 'review_note'),
                'cover_image_url' => $post->coverImageUrl(),
                'is_published' => $post->isPublished(),
                'status' => $post->status()->value,
                'status_label' => $post->status()->label(),
            ],
        ]);
    }

    public function update(PostRequest $request, Post $post): RedirectResponse
    {
        Gate::authorize('update', $post);

        $attributes = [
            ...$request->safe()->only('title', 'category', 'excerpt', 'body', 'cover_image_alt'),
            ...$this->customHtmlAttributes($request),
            ...$this->reviewAttributes($request, $post),
        ];

        if ($request->hasFile('cover_image') || $request->boolean('remove_cover_image')) {
            $this->deleteCoverImage($post);
            $attributes['cover_image'] = $request->file('cover_image')?->store('posts', 'public');
        }

        $post->update($attributes);

        return to_route('admin.posts.index')->with('status', 'Artikel berhasil diperbarui.');
    }

    public function destroy(Post $post): RedirectResponse
    {
        Gate::authorize('delete', $post);

        $this->deleteCoverImage($post);
        $post->delete();

        return to_route('admin.posts.index')->with('status', 'Artikel dihapus.');
    }

    /**
     * Starting outline for an intern's end-of-internship article.
     */
    public static function articleTemplate(): string
    {
        return <<<'MARKDOWN'
            ## Tentang saya
            Nama, sekolah/kampus, jurusan, dan program magang yang diikuti.

            ## Divisi dan tugas sehari-hari
            Apa yang dikerjakan setiap hari, dengan siapa, dan alat apa yang dipakai.

            ## Proyek yang saya kerjakan
            Ceritakan 1–3 proyek nyata: lokasi, apa masalahnya, apa peranmu, hasilnya.

            ## Yang saya pelajari
            Keterampilan teknis dan non-teknis yang didapat.

            ## Tantangan dan cara mengatasinya

            ## Tips untuk calon peserta magang
            MARKDOWN;
    }

    /**
     * Publishing and review fields. Only admins and editors publish or ask for a revision;
     * an intern can only save a draft or send it in for review.
     *
     * @return array{published_at?: mixed, submitted_at?: mixed, review_note?: ?string}
     */
    private function reviewAttributes(PostRequest $request, ?Post $post): array
    {
        /** @var User $user */
        $user = $request->user();

        if ($user->cannot('publish', Post::class)) {
            $isSubmitting = $request->boolean('submit_for_review');

            return [
                'published_at' => null,
                'submitted_at' => $isSubmitting ? now() : null,
                ...($isSubmitting ? ['review_note' => null] : []),
            ];
        }

        if ($request->boolean('request_revision')) {
            return [
                'published_at' => null,
                'submitted_at' => null,
                'review_note' => $request->validated('review_note'),
            ];
        }

        $publishedAt = match (true) {
            ! $request->boolean('is_published') => null,
            $post?->isPublished() => $post->published_at,
            default => now(),
        };

        if ($publishedAt === null) {
            return ['published_at' => null];
        }

        return [
            'published_at' => $publishedAt,
            'submitted_at' => null,
            'review_note' => null,
        ];
    }

    /**
     * Raw HTML runs as-is on the public site, so only admins and editors may set it.
     * Interns' requests leave the stored value untouched.
     *
     * @return array{custom_html?: ?string}
     */
    private function customHtmlAttributes(PostRequest $request): array
    {
        return $request->user()->can('manage-content')
            ? ['custom_html' => $request->validated('custom_html')]
            : [];
    }

    private function deleteCoverImage(Post $post): void
    {
        if ($post->cover_image) {
            Storage::disk('public')->delete($post->cover_image);
        }
    }
}

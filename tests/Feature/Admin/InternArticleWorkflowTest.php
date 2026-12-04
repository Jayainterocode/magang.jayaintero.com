<?php

use App\Enums\PostStatus;
use App\Models\Post;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->intern = User::factory()->intern()->create();
    $this->editor = User::factory()->create();
});

/**
 * @return array<string, string>
 */
function internArticleData(array $overrides = []): array
{
    return [
        'title' => 'Pengalaman magang desain interior',
        'category' => 'Cerita Magang',
        'excerpt' => 'Tiga bulan belajar desain interior di Jaya Intero.',
        'body' => '## Tentang saya',
        ...$overrides,
    ];
}

test('interns save drafts and submit for review without publishing', function () {
    $this->actingAs($this->intern)
        ->post(route('admin.posts.store'), internArticleData([
            'is_published' => '1',
            'submit_for_review' => '1',
        ]))
        ->assertRedirect(route('admin.posts.index'));

    $post = Post::sole();

    expect($post->published_at)->toBeNull()
        ->and($post->submitted_at)->not->toBeNull()
        ->and($post->status())->toBe(PostStatus::InReview)
        ->and($post->user_id)->toBe($this->intern->id);
});

test('interns only see their own articles', function () {
    Post::factory()->draft()->count(2)->create(['user_id' => User::factory()->intern()]);
    Post::factory()->draft()->create(['user_id' => $this->intern->id]);

    $this->actingAs($this->intern)
        ->get(route('admin.posts.index'))
        ->assertInertia(fn (Assert $page) => $page->has('posts.data', 1));
});

test('interns cannot edit, update, or delete someone else\'s article', function () {
    $post = Post::factory()->draft()->create(['user_id' => User::factory()->intern()]);

    $this->actingAs($this->intern)->get(route('admin.posts.edit', $post))->assertForbidden();
    $this->actingAs($this->intern)->put(route('admin.posts.update', $post), internArticleData())->assertForbidden();
    $this->actingAs($this->intern)->delete(route('admin.posts.destroy', $post))->assertForbidden();

    expect($post->fresh())->not->toBeNull();
});

test('interns cannot change an article after it is published', function () {
    $post = Post::factory()->create([
        'user_id' => $this->intern->id,
        'published_at' => now()->subDay(),
    ]);

    $this->actingAs($this->intern)
        ->put(route('admin.posts.update', $post), internArticleData())
        ->assertForbidden();
});

test('editors can request a revision with a note', function () {
    $post = Post::factory()->draft()->create(['user_id' => $this->intern->id, 'submitted_at' => now()]);

    $this->actingAs($this->editor)
        ->put(route('admin.posts.update', $post), internArticleData([
            'request_revision' => '1',
            'review_note' => 'Tambahkan foto proyek.',
        ]))
        ->assertRedirect(route('admin.posts.index'));

    $post->refresh();

    expect($post->submitted_at)->toBeNull()
        ->and($post->review_note)->toBe('Tambahkan foto proyek.')
        ->and($post->status())->toBe(PostStatus::NeedsRevision)
        ->and($post->isPublished())->toBeFalse();
});

test('a revision request needs a note', function () {
    $post = Post::factory()->draft()->create(['user_id' => $this->intern->id, 'submitted_at' => now()]);

    $this->actingAs($this->editor)
        ->put(route('admin.posts.update', $post), internArticleData(['request_revision' => '1']))
        ->assertSessionHasErrors('review_note');
});

test('resubmitting clears the previous review note', function () {
    $post = Post::factory()->draft()->create([
        'user_id' => $this->intern->id,
        'review_note' => 'Tambahkan foto proyek.',
    ]);

    $this->actingAs($this->intern)
        ->put(route('admin.posts.update', $post), internArticleData(['submit_for_review' => '1']))
        ->assertRedirect(route('admin.posts.index'));

    $post->refresh();

    expect($post->review_note)->toBeNull()
        ->and($post->status())->toBe(PostStatus::InReview);
});

test('interns cannot set a review note themselves', function () {
    $post = Post::factory()->draft()->create(['user_id' => $this->intern->id]);

    $this->actingAs($this->intern)->put(route('admin.posts.update', $post), internArticleData([
        'request_revision' => '1',
        'review_note' => 'Catatan palsu',
    ]));

    expect($post->fresh()->review_note)->toBeNull();
});

test('publishing a submitted article clears review fields', function () {
    $post = Post::factory()->draft()->create([
        'user_id' => $this->intern->id,
        'submitted_at' => now(),
        'review_note' => 'Catatan lama',
    ]);

    $this->actingAs($this->editor)
        ->put(route('admin.posts.update', $post), internArticleData(['is_published' => '1']))
        ->assertRedirect(route('admin.posts.index'));

    $post->refresh();

    expect($post->submitted_at)->toBeNull()
        ->and($post->review_note)->toBeNull()
        ->and($post->status())->toBe(PostStatus::Published)
        ->and($post->user_id)->toBe($this->intern->id);
});

test('the cover image alt text is saved', function () {
    $this->actingAs($this->intern)->post(route('admin.posts.store'), internArticleData([
        'cover_image_alt' => 'Peserta memasang plafon gypsum',
    ]));

    expect(Post::sole()->cover_image_alt)->toBe('Peserta memasang plafon gypsum');
});

test('interns get the article template and cannot publish from the form', function () {
    $this->actingAs($this->intern)
        ->get(route('admin.posts.create'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Posts/Form')
            ->where('canPublish', false)
            ->where('articleTemplate', fn (string $template) => str_contains($template, '## Tentang saya')));
});

test('editors do not get the article template', function () {
    $this->actingAs($this->editor)
        ->get(route('admin.posts.create'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('canPublish', true)
            ->where('articleTemplate', null));
});

test('the intern dashboard lists only their own articles and no content stats', function () {
    Post::factory()->draft()->create(['user_id' => $this->intern->id]);
    Post::factory()->create(['user_id' => $this->editor->id]);

    $this->actingAs($this->intern)
        ->get(route('admin.dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('contentStats', null)
            ->has('myPosts', 1));
});

test('the dashboard shows which interns still owe an article', function () {
    $this->intern->delete();

    $overdue = User::factory()->intern()->create(['name' => 'Andi Belum', 'internship_ends_on' => now()->subDay()->toDateString()]);
    $done = User::factory()->intern()->create(['name' => 'Budi Selesai', 'internship_ends_on' => now()->subWeek()->toDateString()]);
    Post::factory()->create(['user_id' => $done->id]);
    Post::factory()->draft()->create(['user_id' => $done->id]);
    $ongoing = User::factory()->intern()->create(['name' => 'Citra Draf', 'internship_ends_on' => now()->addMonth()->toDateString()]);
    Post::factory()->draft()->create(['user_id' => $ongoing->id]);

    $this->actingAs($this->editor)
        ->get(route('admin.dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->has('internReport', 3)
            ->where('internReport.0.name', 'Andi Belum')
            ->where('internReport.0.article_status', 'none')
            ->where('internReport.0.is_overdue', true)
            ->where('internReport.1.name', 'Budi Selesai')
            ->where('internReport.1.article_status', 'published')
            ->where('internReport.1.is_overdue', false)
            ->where('internReport.2.name', 'Citra Draf')
            ->where('internReport.2.article_status', 'draft')
            ->where('internReport.2.is_overdue', false));
});

test('interns do not receive the documentation report', function () {
    $this->actingAs($this->intern)
        ->get(route('admin.dashboard'))
        ->assertInertia(fn (Assert $page) => $page->where('internReport', null));
});

test('an intern gets 403, not validation errors, on someone else\'s article', function () {
    $post = Post::factory()->draft()->create(['user_id' => User::factory()->intern()]);

    $this->actingAs($this->intern)->put(route('admin.posts.update', $post), [])->assertForbidden();
});

test('an intern is not overdue on the last day of their internship', function () {
    $this->intern->update(['internship_ends_on' => today()->toDateString()]);

    $this->actingAs($this->editor)
        ->get(route('admin.dashboard'))
        ->assertInertia(fn (Assert $page) => $page->where('internReport.0.is_overdue', false));
});

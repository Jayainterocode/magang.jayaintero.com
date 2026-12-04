<?php

use App\Models\Post;
use App\Models\Program;
use App\Models\User;

/**
 * @return list<array<string, mixed>>
 */
function jsonLdBlocks(string $html): array
{
    preg_match_all('#<script type="application/ld\+json">(.+?)</script>#s', $html, $matches);

    return array_map(fn (string $json): array => json_decode($json, true, flags: JSON_THROW_ON_ERROR), $matches[1]);
}

/**
 * @return array<string, mixed>|null
 */
function jsonLdOfType(string $html, string $type): ?array
{
    return collect(jsonLdBlocks($html))->firstWhere('@type', $type);
}

test('article pages render description, canonical and og tags in the initial html', function () {
    $post = Post::factory()->create(['excerpt' => 'Cerita tiga bulan magang di proyek renovasi.']);

    $this->get(route('posts.show', $post))
        ->assertOk()
        ->assertSee('<title>'.e($post->title).' · Magang Jaya Intero</title>', false)
        ->assertSee('<link rel="canonical" href="'.route('posts.show', $post).'">', false)
        ->assertSee('<meta property="og:type" content="article">', false)
        ->assertSee('<meta name="description" content="Cerita tiga bulan magang di proyek renovasi.">', false)
        ->assertSee('<meta name="robots" content="index, follow, max-image-preview:large">', false);
});

test('json-ld cannot break out of the script tag', function () {
    $post = Post::factory()->create(['title' => '</script><script>alert(1)</script>']);

    $response = $this->get(route('posts.show', $post));

    $response->assertDontSee('</script><script>alert(1)', false);
    expect(jsonLdOfType($response->getContent(), 'BlogPosting')['headline'])->toBe('</script><script>alert(1)</script>');
});

test('canonical keeps the page number but drops tracking params', function () {
    Post::factory()->count(12)->create();

    $this->get('/artikel?page=2&utm_source=wa')
        ->assertSee('<link rel="canonical" href="'.url('/artikel').'?page=2">', false);

    $this->get('/artikel?page=1')
        ->assertSee('<link rel="canonical" href="'.url('/artikel').'">', false);
});

test('admin responses are noindex', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('admin.dashboard'))
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow');

    auth()->logout();

    $this->get(route('admin.login'))->assertHeader('X-Robots-Tag', 'noindex, nofollow');
});

test('public pages are not sent an x-robots-tag header', function () {
    $this->get(route('home'))->assertHeaderMissing('X-Robots-Tag');
});

test('every public page renders its own canonical and is indexable', function (string $routeName) {
    $this->get(route($routeName))
        ->assertOk()
        ->assertSee('<link rel="canonical" href="'.route($routeName).'">', false)
        ->assertSee('<meta name="robots" content="index, follow', false);
})->with(['home', 'programs.index', 'posts.index', 'about', 'faq', 'gallery', 'applications.create']);

test('status pages are noindex', function () {
    $this->get(route('applications.status'))
        ->assertSee('<meta name="robots" content="noindex, follow">', false);
});

test('the home page describes the site and organization', function () {
    $html = $this->get(route('home'))->getContent();

    expect(jsonLdOfType($html, 'WebSite')['name'])->toBe('Magang Jaya Intero')
        ->and(jsonLdOfType($html, 'Organization')['name'])->toBe('Jaya Intero');
});

test('article json-ld has headline, dates, author and breadcrumbs', function () {
    $intern = User::factory()->intern()->create(['name' => 'Rina Peserta']);
    $post = Post::factory()->create(['user_id' => $intern->id]);

    $html = $this->get(route('posts.show', $post))->getContent();
    $article = jsonLdOfType($html, 'BlogPosting');

    expect($article['headline'])->toBe($post->title)
        ->and($article['datePublished'])->toBe($post->published_at->toIso8601String())
        ->and($article['dateModified'])->toBe($post->updated_at->toIso8601String())
        ->and($article['author'])->toBe(['@type' => 'Person', 'name' => 'Rina Peserta'])
        ->and(jsonLdOfType($html, 'BreadcrumbList')['itemListElement'])->toHaveCount(3);
});

test('open programs emit a job posting and closed ones do not', function () {
    $open = Program::factory()->create();
    $closed = Program::factory()->closed()->create();

    $posting = jsonLdOfType($this->get(route('programs.show', $open))->getContent(), 'JobPosting');

    expect($posting['title'])->toBe($open->title)
        ->and($posting['employmentType'])->toBe('INTERN')
        ->and($posting['hiringOrganization']['name'])->toBe('Jaya Intero')
        ->and(jsonLdOfType($this->get(route('programs.show', $closed))->getContent(), 'JobPosting'))->toBeNull();
});

test('breadcrumbs stay complete when an article shares a label with the trail', function () {
    $post = Post::factory()->create(['title' => 'Artikel']);

    $trail = jsonLdOfType($this->get(route('posts.show', $post))->getContent(), 'BreadcrumbList')['itemListElement'];

    expect($trail)->toHaveCount(3)
        ->and($trail[2]['item'])->toBe(route('posts.show', $post));
});

test('articles without a cover leave the image out of the json-ld', function () {
    $post = Post::factory()->create(['cover_image' => null]);

    expect(jsonLdOfType($this->get(route('posts.show', $post))->getContent(), 'BlogPosting'))->not->toHaveKey('image');
});

test('non-paginated pages ignore a page parameter in the canonical', function () {
    $this->get('/faq?page=3')->assertSee('<link rel="canonical" href="'.route('faq').'">', false);
});

test('an article list page past the last page is a 404', function () {
    Post::factory()->count(2)->create();

    $this->get('/artikel?page=5')->assertNotFound();
});

test('descriptions are plain text without markdown or double-escaped entities', function () {
    $post = Post::factory()->create(['excerpt' => '**Renovasi** dapur & kamar mandi']);

    $this->get(route('posts.show', $post))
        ->assertSee('<meta name="description" content="Renovasi dapur &amp; kamar mandi">', false);
});

<?php

use App\Models\Post;
use App\Models\Program;

test('the sitemap lists public pages, published programs and published articles', function () {
    $program = Program::factory()->create();
    $post = Post::factory()->create();

    $this->get(route('sitemap'))
        ->assertOk()
        ->assertHeader('Content-Type', 'application/xml; charset=UTF-8')
        ->assertSee('<loc>'.route('home').'</loc>', false)
        ->assertSee('<loc>'.route('posts.index').'</loc>', false)
        ->assertSee('<loc>'.route('programs.show', $program).'</loc>', false)
        ->assertSee('<loc>'.route('posts.show', $post).'</loc>', false)
        ->assertSee('<lastmod>'.$post->updated_at->toAtomString().'</lastmod>', false);
});

test('the sitemap leaves out unpublished content and non-indexable pages', function () {
    $draftProgram = Program::factory()->draft()->create();
    $draftPost = Post::factory()->draft()->create();
    $reviewPost = Post::factory()->draft()->create(['submitted_at' => now()]);

    $this->get(route('sitemap'))
        ->assertDontSee(route('programs.show', $draftProgram), false)
        ->assertDontSee(route('posts.show', $draftPost), false)
        ->assertDontSee(route('posts.show', $reviewPost), false)
        ->assertDontSee(route('applications.status'), false)
        ->assertDontSee('/admin', false);
});

test('robots.txt points crawlers to the sitemap', function () {
    $this->get(route('robots'))
        ->assertOk()
        ->assertHeader('Content-Type', 'text/plain; charset=UTF-8')
        ->assertSee('Sitemap: '.route('sitemap'), false)
        ->assertDontSee('Disallow: /admin', false);
});

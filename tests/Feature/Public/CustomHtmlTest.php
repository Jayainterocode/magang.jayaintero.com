<?php

use App\Models\Page;
use App\Models\Post;
use App\Models\Program;
use App\Models\Setting;
use Inertia\Testing\AssertableInertia as Assert;

test('published custom pages are served at their slug', function () {
    Page::factory()->create([
        'slug' => 'video-profil',
        'title' => 'Video Profil',
        'body' => '',
        'custom_html' => '<iframe src="https://www.youtube.com/embed/abc"></iframe>',
    ]);

    $this->get('/halaman/video-profil')
        ->assertOk()
        ->assertSee('<title>Video Profil · Magang Jaya Intero</title>', false)
        ->assertInertia(fn (Assert $page) => $page
            ->component('Public/Pages/Show')
            ->where('page.title', 'Video Profil')
            ->where('page.body_html', null)
            ->where('page.custom_html', '<iframe src="https://www.youtube.com/embed/abc"></iframe>')
        );
});

test('unpublished custom pages and fixed pages are not served at a slug', function () {
    Page::factory()->hidden()->create(['slug' => 'draf']);

    $this->get('/halaman/draf')->assertNotFound();
    $this->get('/halaman/about')->assertNotFound();
});

test('only published pages marked for the menu are shared with the layout', function () {
    Page::factory()->inMenu()->create(['title' => 'Info Beasiswa', 'slug' => 'info-beasiswa']);
    Page::factory()->inMenu()->hidden()->create(['title' => 'Draf']);
    Page::factory()->create(['title' => 'Tidak di menu']);

    $this->get(route('home'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('menuPages', [['title' => 'Info Beasiswa', 'href' => '/halaman/info-beasiswa']])
        );
});

test('the sitemap lists published custom pages only', function () {
    Page::factory()->create(['slug' => 'terbit']);
    Page::factory()->hidden()->create(['slug' => 'draf']);

    $this->get(route('sitemap'))
        ->assertSee(url('/halaman/terbit'))
        ->assertDontSee(url('/halaman/draf'));
});

test('custom html reaches the about page, articles and the application form', function () {
    Page::create(['key' => 'about', 'title' => 'Tentang', 'body' => 'Isi', 'custom_html' => '<iframe id="about"></iframe>']);
    $post = Post::factory()->create(['custom_html' => '<iframe id="post"></iframe>']);
    Program::factory()->create();
    Setting::store(['application_custom_html' => '<iframe id="daftar"></iframe>']);

    $this->get(route('about'))
        ->assertInertia(fn (Assert $page) => $page->where('page.custom_html', '<iframe id="about"></iframe>'));

    $this->get(route('posts.show', $post))
        ->assertInertia(fn (Assert $page) => $page->where('post.custom_html', '<iframe id="post"></iframe>'));

    $this->get(route('applications.create'))
        ->assertInertia(fn (Assert $page) => $page->where('customHtml', '<iframe id="daftar"></iframe>'));
});

test('custom html reaches the public program page', function () {
    $program = Program::factory()->create(['custom_html' => '<section id="seo-program"></section>']);

    $this->get(route('programs.show', $program))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Public/Programs/Show')
            ->where('program.custom_html', '<section id="seo-program"></section>')
        );
});

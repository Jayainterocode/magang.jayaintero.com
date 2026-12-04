<?php

use App\Models\Page;
use App\Models\Post;
use App\Models\Setting;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->editor = User::factory()->create();
});

test('editors can create a page with custom html and an automatic slug', function () {
    $this->actingAs($this->editor)
        ->post(route('admin.pages.store'), [
            'title' => 'Video Profil Perusahaan',
            'intro' => 'Kenali Jaya Intero lewat video.',
            'body' => '',
            'custom_html' => '<iframe src="https://www.youtube.com/embed/abc"></iframe>',
            'is_published' => '1',
            'show_in_menu' => '1',
        ])
        ->assertRedirect(route('admin.pages.index'));

    $page = Page::sole();

    expect($page->slug)->toBe('video-profil-perusahaan')
        ->and($page->key)->toBeNull()
        ->and($page->custom_html)->toContain('youtube.com/embed/abc')
        ->and($page->is_published)->toBeTrue()
        ->and($page->show_in_menu)->toBeTrue();
});

test('a page needs either body text or custom html', function () {
    $this->actingAs($this->editor)
        ->post(route('admin.pages.store'), ['title' => 'Kosong', 'body' => '', 'custom_html' => ''])
        ->assertSessionHasErrors('body');
});

test('page slugs must be unique and url friendly', function (string $slug) {
    Page::factory()->create(['slug' => 'info-beasiswa']);

    $this->actingAs($this->editor)
        ->post(route('admin.pages.store'), ['title' => 'Info', 'slug' => $slug, 'body' => 'Isi'])
        ->assertSessionHasErrors('slug');
})->with(['info-beasiswa', 'Info Beasiswa', 'info/../beasiswa']);

test('editors can update and delete their own pages', function () {
    $page = Page::factory()->create(['slug' => 'lama']);

    $this->actingAs($this->editor)
        ->put(route('admin.pages.custom.update', $page), [
            'title' => 'Judul baru',
            'slug' => 'baru',
            'body' => 'Isi baru',
        ])
        ->assertRedirect(route('admin.pages.index'));

    expect($page->fresh())
        ->slug->toBe('baru')
        ->is_published->toBeFalse();

    $this->actingAs($this->editor)
        ->delete(route('admin.pages.custom.destroy', $page))
        ->assertRedirect(route('admin.pages.index'));

    expect(Page::count())->toBe(0);
});

test('fixed pages cannot be edited or deleted through the page cms', function () {
    $about = Page::create(['key' => 'about', 'title' => 'Tentang', 'body' => 'Isi']);

    $this->actingAs($this->editor)->get(route('admin.pages.custom.edit', $about))->assertNotFound();
    $this->actingAs($this->editor)->delete(route('admin.pages.custom.destroy', $about))->assertNotFound();

    expect($about->fresh())->not->toBeNull();
});

test('the page list shows fixed and custom pages', function () {
    Page::factory()->create(['title' => 'Info Beasiswa']);

    $this->actingAs($this->editor)
        ->get(route('admin.pages.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Pages/Index')
            ->has('pages', 2)
            ->has('customPages', 1)
            ->where('customPages.0.title', 'Info Beasiswa')
        );
});

test('interns cannot use the page cms', function () {
    $intern = User::factory()->intern()->create();

    $this->actingAs($intern)->get(route('admin.pages.create'))->assertForbidden();
    $this->actingAs($intern)->post(route('admin.pages.store'), ['title' => 'X', 'body' => 'Y'])->assertForbidden();
});

test('editors can add custom html to the about page', function () {
    $this->actingAs($this->editor)
        ->put(route('admin.pages.update', 'about'), [
            'title' => 'Tentang Magang',
            'body' => 'Isi',
            'custom_html' => '<iframe src="https://maps.google.com/x"></iframe>',
        ])
        ->assertRedirect(route('admin.pages.index'));

    expect(Page::forKey('about')->custom_html)->toContain('maps.google.com');
});

test('editors can add custom html to an article', function () {
    $this->actingAs($this->editor)
        ->post(route('admin.posts.store'), [
            'title' => 'Video kegiatan',
            'category' => 'Kegiatan',
            'excerpt' => 'Ringkasan.',
            'body' => 'Isi.',
            'custom_html' => '<blockquote class="instagram-media"></blockquote><script async src="https://www.instagram.com/embed.js"></script>',
        ])
        ->assertRedirect(route('admin.posts.index'));

    expect(Post::sole()->custom_html)->toContain('instagram.com/embed.js');
});

test('interns cannot set custom html on their articles', function () {
    $intern = User::factory()->intern()->create();

    $this->actingAs($intern)
        ->post(route('admin.posts.store'), [
            'title' => 'Cerita magang',
            'category' => 'Cerita Magang',
            'excerpt' => 'Ringkasan.',
            'body' => 'Isi.',
            'custom_html' => '<script>alert(1)</script>',
        ])
        ->assertRedirect(route('admin.posts.index'));

    expect(Post::sole()->custom_html)->toBeNull();

    $this->actingAs($intern)
        ->get(route('admin.posts.create'))
        ->assertInertia(fn (Assert $page) => $page->where('canEmbedHtml', false));
});

test('an intern editing an article keeps custom html added by an editor', function () {
    $intern = User::factory()->intern()->create();
    $post = Post::factory()->draft()->for($intern, 'author')->create(['custom_html' => '<iframe></iframe>']);

    $this->actingAs($intern)
        ->put(route('admin.posts.update', $post), [
            'title' => 'Judul revisi',
            'category' => 'Cerita Magang',
            'excerpt' => 'Ringkasan.',
            'body' => 'Isi.',
            'custom_html' => '',
        ])
        ->assertRedirect(route('admin.posts.index'));

    expect($post->fresh()->custom_html)->toBe('<iframe></iframe>');
});

test('admins can set custom html for the application page', function () {
    $this->actingAs(User::factory()->admin()->create())
        ->put(route('admin.settings.update'), [
            'registration_open' => '1',
            'application_custom_html' => '<iframe src="https://www.youtube.com/embed/panduan"></iframe>',
        ])
        ->assertRedirect(route('admin.settings.edit'));

    expect(Setting::value('application_custom_html'))->toContain('embed/panduan');
});

<?php

use App\Models\Partner;
use App\Models\Setting;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->editor = User::factory()->create();
});

/**
 * @return array<string, mixed>
 */
function validAppearanceData(array $overrides = []): array
{
    return [
        'nav_items' => [
            ['label' => 'Program', 'url' => '/program'],
            ['label' => 'Instagram', 'url' => 'https://instagram.com/jayaintero.id'],
        ],
        'nav_cta_label' => 'Daftar Sekarang',
        'nav_cta_url' => '/daftar',
        'footer_tagline' => 'Magang di proyek nyata.',
        'footer_links' => [['label' => 'Mitra', 'url' => '/mitra']],
        'footer_affiliation_title' => 'Bagian dari',
        'footer_copyright' => 'Jaya Intero.',
        ...$overrides,
    ];
}

test('the editor shows default navbar and footer content', function () {
    $this->actingAs($this->editor)
        ->get(route('admin.appearance.edit'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Appearance/Edit')
            ->where('layout.nav_items.0', ['label' => 'Program', 'url' => '/program'])
            ->where('layout.nav_cta_url', '/daftar')
            ->where('layout.footer_affiliation_title', 'Berafiliasi dengan')
        );
});

test('editors can change the navbar and footer', function () {
    $this->actingAs($this->editor)
        ->put(route('admin.appearance.update'), validAppearanceData())
        ->assertRedirect(route('admin.appearance.edit'));

    $layout = Setting::layout();

    expect($layout['nav_items'])->toBe([
        ['label' => 'Program', 'url' => '/program'],
        ['label' => 'Instagram', 'url' => 'https://instagram.com/jayaintero.id'],
    ])
        ->and($layout['nav_cta_label'])->toBe('Daftar Sekarang')
        ->and($layout['footer_links'])->toBe([['label' => 'Mitra', 'url' => '/mitra']])
        ->and($layout['footer_affiliation_title'])->toBe('Bagian dari');
});

test('removing every menu link saves an empty menu', function () {
    $this->actingAs($this->editor)
        ->put(route('admin.appearance.update'), validAppearanceData(['nav_items' => null, 'nav_cta_label' => '', 'nav_cta_url' => '']))
        ->assertRedirect(route('admin.appearance.edit'));

    expect(Setting::layout()['nav_items'])->toBe([])
        ->and(Setting::layout()['nav_cta_label'])->toBeNull();
});

test('links must be site paths or http urls', function (string $url) {
    $this->actingAs($this->editor)
        ->put(route('admin.appearance.update'), validAppearanceData(['nav_items' => [['label' => 'X', 'url' => $url]]]))
        ->assertSessionHasErrors('nav_items.0.url');
})->with(['javascript:alert(1)', 'program', 'ftp://example.com', '/ada spasi']);

test('a navbar button needs both text and link', function () {
    $this->actingAs($this->editor)
        ->put(route('admin.appearance.update'), validAppearanceData(['nav_cta_label' => 'Daftar', 'nav_cta_url' => '']))
        ->assertSessionHasErrors('nav_cta_url');
});

test('interns cannot edit the navbar and footer', function () {
    $intern = User::factory()->intern()->create();

    $this->actingAs($intern)->get(route('admin.appearance.edit'))->assertForbidden();
    $this->actingAs($intern)->put(route('admin.appearance.update'), validAppearanceData())->assertForbidden();
});

test('every public page receives the layout with collaborator logos', function () {
    Setting::store(['nav_items' => json_encode([['label' => 'Beranda', 'url' => '/']])]);
    Partner::factory()->collaborator()->create(['name' => 'CV Upper Digital Agency']);
    Partner::factory()->create(['name' => 'SMK Bukan Afiliasi']);

    $this->get(route('faq'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('layout.nav_items', [['label' => 'Beranda', 'url' => '/']])
            ->has('layout.affiliates', 1)
            ->where('layout.affiliates.0.name', 'CV Upper Digital Agency')
            ->where('layout.affiliates.0.logo_url', null)
        );
});

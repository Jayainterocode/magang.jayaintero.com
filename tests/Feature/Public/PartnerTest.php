<?php

use App\Models\Partner;
use App\Models\Program;
use Database\Seeders\PartnerSeeder;
use Inertia\Testing\AssertableInertia as Assert;

test('the partners page lists published partners in order', function () {
    Partner::factory()->create(['name' => 'SMK Kedua', 'sort_order' => 20]);
    Partner::factory()->collaborator()->create(['name' => 'CV Pertama', 'sort_order' => 0]);
    Partner::factory()->hidden()->create(['name' => 'Tersembunyi']);

    $this->get(route('partners.index'))
        ->assertOk()
        ->assertSee('<title>Kolaborasi &amp; Mitra · Magang Jaya Intero</title>', false)
        ->assertInertia(fn (Assert $page) => $page
            ->component('Public/Partners')
            ->has('partners', 2)
            ->where('partners.0.name', 'CV Pertama')
            ->where('partners.0.type_label', 'Kolaborasi')
            ->where('partners.1.name', 'SMK Kedua')
        );
});

test('partners are shown on the home and about pages', function () {
    Partner::factory()->create(['name' => 'SMK Bina Grafika']);

    $this->get(route('home'))
        ->assertInertia(fn (Assert $page) => $page->where('partners.0.name', 'SMK Bina Grafika'));

    $this->get(route('about'))
        ->assertInertia(fn (Assert $page) => $page->where('partners.0.name', 'SMK Bina Grafika'));
});

test('program pages name the partner running the program', function () {
    $partner = Partner::factory()->collaborator()->create(['name' => 'CV Upper Digital Agency']);
    $program = Program::factory()->create(['partner_id' => $partner->id]);

    $this->get(route('programs.show', $program))
        ->assertInertia(fn (Assert $page) => $page->where('program.partner', 'CV Upper Digital Agency'));

    $this->get(route('programs.index'))
        ->assertInertia(fn (Assert $page) => $page->where('programs.0.partner', 'CV Upper Digital Agency'));
});

test('a hidden partner is not named on program pages', function () {
    $program = Program::factory()->create(['partner_id' => Partner::factory()->hidden()->create()->id]);

    $this->get(route('programs.show', $program))
        ->assertInertia(fn (Assert $page) => $page->where('program.partner', null));
});

test('the sitemap lists the partners page', function () {
    $this->get(route('sitemap'))->assertSee(route('partners.index'));
});

test('the partner seeder adds the current partners once and keeps admin edits', function () {
    $this->seed(PartnerSeeder::class);
    Partner::query()->where('name', 'SMK Telkom')->update(['name' => 'SMK Telkom 1 Medan']);
    Partner::query()->where('name', 'SMK Multi Karya')->update(['description' => 'Diubah admin']);

    $this->seed(PartnerSeeder::class);

    expect(Partner::query()->where('name', 'CV Upper Digital Agency')->count())->toBe(1)
        ->and(Partner::query()->where('name', 'SMK Multi Karya')->value('description'))->toBe('Diubah admin');
});

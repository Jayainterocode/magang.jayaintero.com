<?php

use App\Enums\EducationLevel;
use App\Models\Application;
use App\Models\Partner;
use App\Models\Program;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * @return array<string, mixed>
 */
function validProgramData(array $overrides = []): array
{
    return [
        'title' => 'Magang Desain Interior',
        'division' => 'Desain Interior',
        'education_levels' => ['smk', 's1'],
        'summary' => 'Belajar membuat desain interior untuk proyek renovasi.',
        'description' => 'Deskripsi program.',
        'qualifications' => '- Jurusan desain',
        'duration_months' => 3,
        'quota' => 4,
        'opens_at' => '2026-12-01',
        'closes_at' => '2026-12-31',
        'is_published' => '1',
        ...$overrides,
    ];
}

test('editors cannot manage programs', function () {
    $editor = User::factory()->create();

    $this->actingAs($editor)->get(route('admin.programs.index'))->assertForbidden();
    $this->actingAs($editor)->post(route('admin.programs.store'), validProgramData())->assertForbidden();
});

test('admins see the program list', function () {
    Program::factory()->count(2)->create();

    $this->actingAs(User::factory()->admin()->create())
        ->get(route('admin.programs.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Programs/Index')
            ->has('programs.data', 2)
        );
});

test('admins can create a program with a generated slug', function () {
    $this->actingAs(User::factory()->admin()->create())
        ->post(route('admin.programs.store'), validProgramData())
        ->assertRedirect(route('admin.programs.index'));

    $program = Program::sole();

    expect($program->slug)->toBe('magang-desain-interior')
        ->and($program->is_published)->toBeTrue()
        ->and($program->education_levels->all())->toBe([EducationLevel::Smk, EducationLevel::S1]);
});

test('duplicate titles get a unique slug', function () {
    Program::factory()->create(['title' => 'Magang Desain Interior', 'slug' => 'magang-desain-interior']);

    $this->actingAs(User::factory()->admin()->create())
        ->post(route('admin.programs.store'), validProgramData());

    expect(Program::latest('id')->first()->slug)->toBe('magang-desain-interior-2');
});

test('program validation rejects bad input', function () {
    $this->actingAs(User::factory()->admin()->create())
        ->post(route('admin.programs.store'), validProgramData([
            'title' => '',
            'education_levels' => ['sd'],
            'closes_at' => '2026-11-01',
        ]))
        ->assertSessionHasErrors(['title', 'education_levels.0', 'closes_at']);

    expect(Program::count())->toBe(0);
});

test('an unchecked publish box saves the program as a draft', function () {
    $program = Program::factory()->create();
    $data = validProgramData();
    unset($data['is_published']);

    $this->actingAs(User::factory()->admin()->create())
        ->put(route('admin.programs.update', $program), $data)
        ->assertRedirect(route('admin.programs.index'));

    expect($program->fresh()->is_published)->toBeFalse()
        ->and($program->fresh()->title)->toBe('Magang Desain Interior');
});

test('a program with applications cannot be deleted', function () {
    $program = Program::factory()->create();
    Application::factory()->for($program)->create();

    $this->actingAs(User::factory()->admin()->create())
        ->from(route('admin.programs.index'))
        ->delete(route('admin.programs.destroy', $program))
        ->assertRedirect(route('admin.programs.index'))
        ->assertSessionHas('status');

    expect(Program::count())->toBe(1);
});

test('admins can delete a program', function () {
    $program = Program::factory()->create();

    $this->actingAs(User::factory()->admin()->create())
        ->delete(route('admin.programs.destroy', $program))
        ->assertRedirect(route('admin.programs.index'));

    expect(Program::count())->toBe(0);
});

test('admins can keep registration open with no deadline', function () {
    $this->actingAs(User::factory()->admin()->create())
        ->post(route('admin.programs.store'), validProgramData([
            'opens_at' => now()->subDay()->toDateString(),
            'has_deadline' => '0',
            'closes_at' => '2026-12-31',
        ]))
        ->assertRedirect(route('admin.programs.index'));

    $program = Program::sole();

    expect($program->closes_at)->toBeNull()
        ->and($program->isOpen())->toBeTrue();
});

test('a program with a deadline needs a closing date', function () {
    $this->actingAs(User::factory()->admin()->create())
        ->post(route('admin.programs.store'), validProgramData(['has_deadline' => '1', 'closes_at' => '']))
        ->assertSessionHasErrors('closes_at');
});

test('removing the deadline from a program clears its closing date', function () {
    $program = Program::factory()->create(['closes_at' => now()->addWeek()]);

    $this->actingAs(User::factory()->admin()->create())
        ->put(route('admin.programs.update', $program), validProgramData(['has_deadline' => '0']))
        ->assertRedirect(route('admin.programs.index'));

    expect($program->fresh()->closes_at)->toBeNull();
});

test('the edit form knows whether a program has a deadline', function () {
    $program = Program::factory()->create(['closes_at' => null]);

    $this->actingAs(User::factory()->admin()->create())
        ->get(route('admin.programs.edit', $program))
        ->assertInertia(fn (Assert $page) => $page->where('program.has_deadline', false));
});

test('admins can add custom html to a program', function () {
    $html = '<section class="seo"><h2>Gaji dan fasilitas</h2></section><script type="application/ld+json">{}</script>';

    $this->actingAs(User::factory()->admin()->create())
        ->post(route('admin.programs.store'), validProgramData(['custom_html' => $html]))
        ->assertRedirect(route('admin.programs.index'));

    $program = Program::sole();

    expect($program->custom_html)->toBe($html);

    $this->actingAs(User::factory()->admin()->create())
        ->get(route('admin.programs.edit', $program))
        ->assertInertia(fn (Assert $page) => $page->where('program.custom_html', $html));
});

test('updating a program without custom html clears it', function () {
    $program = Program::factory()->create(['custom_html' => '<p>lama</p>']);

    $this->actingAs(User::factory()->admin()->create())
        ->put(route('admin.programs.update', $program), validProgramData(['custom_html' => '']))
        ->assertRedirect(route('admin.programs.index'));

    expect($program->fresh()->custom_html)->toBeNull();
});

test('admins can run a program together with a partner', function () {
    $partner = Partner::factory()->collaborator()->create();

    $this->actingAs(User::factory()->admin()->create())
        ->post(route('admin.programs.store'), validProgramData(['partner_id' => $partner->id]))
        ->assertRedirect(route('admin.programs.index'));

    expect(Program::sole()->partner_id)->toBe($partner->id);

    $this->actingAs(User::factory()->admin()->create())
        ->get(route('admin.programs.create'))
        ->assertInertia(fn (Assert $page) => $page->where('partners.0.value', $partner->id));
});

test('a program partner must exist', function () {
    $this->actingAs(User::factory()->admin()->create())
        ->post(route('admin.programs.store'), validProgramData(['partner_id' => 999]))
        ->assertSessionHasErrors('partner_id');
});

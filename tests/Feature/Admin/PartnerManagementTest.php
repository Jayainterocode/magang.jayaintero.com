<?php

use App\Enums\PartnerType;
use App\Models\Partner;
use App\Models\Program;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    Storage::fake('public');
    $this->editor = User::factory()->create();
});

test('editors can add a collaborator with a logo', function () {
    $this->actingAs($this->editor)
        ->post(route('admin.partners.store'), [
            'name' => 'CV Upper Digital Agency',
            'type' => 'collaborator',
            'description' => 'Penyelenggara magang RPL dan DKV.',
            'logo' => UploadedFile::fake()->image('logo.png'),
            'website_url' => 'https://upper.example.com',
            'sort_order' => 0,
            'is_published' => '1',
        ])
        ->assertRedirect(route('admin.partners.index'));

    $partner = Partner::sole();

    expect($partner->type)->toBe(PartnerType::Collaborator)
        ->and($partner->is_published)->toBeTrue();
    Storage::disk('public')->assertExists($partner->logo);
});

test('partner input is validated', function () {
    $this->actingAs($this->editor)
        ->post(route('admin.partners.store'), ['name' => '', 'type' => 'unknown', 'website_url' => 'bukan-url', 'sort_order' => 0])
        ->assertSessionHasErrors(['name', 'type', 'website_url']);
});

test('removing a partner logo deletes the file', function () {
    $logo = UploadedFile::fake()->image('logo.png')->store('partners', 'public');
    $partner = Partner::factory()->create(['logo' => $logo]);

    $this->actingAs($this->editor)
        ->put(route('admin.partners.update', $partner), [
            'name' => $partner->name,
            'type' => 'school',
            'sort_order' => 1,
            'remove_logo' => '1',
        ])
        ->assertRedirect(route('admin.partners.index'));

    expect($partner->fresh())
        ->logo->toBeNull()
        ->is_published->toBeFalse();
    Storage::disk('public')->assertMissing($logo);
});

test('deleting a partner keeps its programs', function () {
    $partner = Partner::factory()->collaborator()->create();
    $program = Program::factory()->create(['partner_id' => $partner->id]);

    $this->actingAs($this->editor)
        ->delete(route('admin.partners.destroy', $partner))
        ->assertRedirect(route('admin.partners.index'));

    expect(Partner::count())->toBe(0)
        ->and($program->fresh()->partner_id)->toBeNull();
});

test('the partner list counts linked programs', function () {
    $partner = Partner::factory()->collaborator()->create();
    Program::factory()->count(2)->create(['partner_id' => $partner->id]);

    $this->actingAs($this->editor)
        ->get(route('admin.partners.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Partners/Index')
            ->where('partners.0.programs_count', 2)
        );
});

test('interns cannot manage partners', function () {
    $intern = User::factory()->intern()->create();

    $this->actingAs($intern)->get(route('admin.partners.index'))->assertForbidden();
    $this->actingAs($intern)->post(route('admin.partners.store'), ['name' => 'X', 'type' => 'school', 'sort_order' => 0])->assertForbidden();
});

test('uploaded logos lose their blank margin and are scaled down', function () {
    $image = imagecreatetruecolor(1600, 1000);
    imagefill($image, 0, 0, imagecolorallocate($image, 255, 255, 255));
    imagefilledrectangle($image, 400, 300, 1199, 699, imagecolorallocate($image, 0, 51, 170));
    $path = tempnam(sys_get_temp_dir(), 'logo').'.png';
    imagepng($image, $path);

    $this->actingAs($this->editor)
        ->post(route('admin.partners.store'), [
            'name' => 'CV Upper Digital Agency',
            'type' => 'collaborator',
            'logo' => new UploadedFile($path, 'logo.png', 'image/png', null, true),
            'sort_order' => 0,
        ])
        ->assertRedirect(route('admin.partners.index'));

    [$width, $height] = getimagesizefromstring(Storage::disk('public')->get(Partner::sole()->logo));

    expect($width)->toBe(600)
        ->and($height)->toBe(300);
});

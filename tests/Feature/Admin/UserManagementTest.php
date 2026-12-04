<?php

use App\Enums\UserRole;
use App\Models\Post;
use App\Models\Program;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->admin = User::factory()->admin()->create();
});

test('admins see the user list', function () {
    User::factory()->intern()->create(['name' => 'Rina Peserta']);

    $this->actingAs($this->admin)
        ->get(route('admin.users.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Admin/Users/Index')->has('users.data', 2));
});

test('admins can create an intern account linked to a program', function () {
    $program = Program::factory()->create();

    $this->actingAs($this->admin)
        ->post(route('admin.users.store'), [
            'name' => 'Rina Peserta',
            'email' => 'rina@example.com',
            'role' => 'intern',
            'password' => 'rahasia-panjang-123',
            'program_id' => $program->id,
            'internship_ends_on' => '2027-02-28',
        ])
        ->assertRedirect(route('admin.users.index'));

    $intern = User::where('email', 'rina@example.com')->sole();

    expect($intern->role)->toBe(UserRole::Intern)
        ->and($intern->program_id)->toBe($program->id)
        ->and($intern->internship_ends_on->toDateString())->toBe('2027-02-28')
        ->and(Hash::check('rahasia-panjang-123', $intern->password))->toBeTrue();
});

test('an intern account needs a program', function () {
    $this->actingAs($this->admin)
        ->post(route('admin.users.store'), [
            'name' => 'Rina Peserta',
            'email' => 'rina@example.com',
            'role' => 'intern',
            'password' => 'rahasia-panjang-123',
        ])
        ->assertSessionHasErrors('program_id');
});

test('staff accounts do not keep internship fields', function () {
    $this->actingAs($this->admin)->post(route('admin.users.store'), [
        'name' => 'Editor Baru',
        'email' => 'editor@example.com',
        'role' => 'editor',
        'password' => 'rahasia-panjang-123',
        'program_id' => Program::factory()->create()->id,
        'internship_ends_on' => '2027-02-28',
    ]);

    $editor = User::where('email', 'editor@example.com')->sole();

    expect($editor->program_id)->toBeNull()
        ->and($editor->internship_ends_on)->toBeNull();
});

test('updating a user without a password keeps the old one', function () {
    $intern = User::factory()->intern()->create();
    $oldHash = $intern->password;

    $this->actingAs($this->admin)
        ->put(route('admin.users.update', $intern), [
            'name' => 'Nama Baru',
            'email' => $intern->email,
            'role' => 'intern',
            'program_id' => $intern->program_id,
        ])
        ->assertRedirect(route('admin.users.index'));

    expect($intern->fresh()->name)->toBe('Nama Baru')
        ->and($intern->fresh()->password)->toBe($oldHash);
});

test('editors and interns cannot manage users', function (string $state) {
    $user = $state === 'intern' ? User::factory()->intern()->create() : User::factory()->create();

    $this->actingAs($user)->get(route('admin.users.index'))->assertForbidden();
})->with(['editor', 'intern']);

test('admins cannot delete their own account', function () {
    $this->actingAs($this->admin)
        ->delete(route('admin.users.destroy', $this->admin))
        ->assertForbidden();

    expect($this->admin->fresh())->not->toBeNull();
});

test('deleting an intern keeps their published articles', function () {
    $intern = User::factory()->intern()->create();
    $post = Post::factory()->create(['user_id' => $intern->id]);

    $this->actingAs($this->admin)
        ->delete(route('admin.users.destroy', $intern))
        ->assertRedirect(route('admin.users.index'));

    expect(User::find($intern->id))->toBeNull()
        ->and($post->fresh()->user_id)->toBeNull();
});

test('the last admin cannot lose the admin role', function () {
    $this->actingAs($this->admin)
        ->put(route('admin.users.update', $this->admin), [
            'name' => $this->admin->name,
            'email' => $this->admin->email,
            'role' => 'editor',
        ])
        ->assertSessionHasErrors('role');

    expect($this->admin->fresh()->role)->toBe(UserRole::Admin);
});

test('an admin can be demoted while another admin remains', function () {
    $otherAdmin = User::factory()->admin()->create();

    $this->actingAs($this->admin)
        ->put(route('admin.users.update', $otherAdmin), [
            'name' => $otherAdmin->name,
            'email' => $otherAdmin->email,
            'role' => 'editor',
        ])
        ->assertRedirect(route('admin.users.index'));

    expect($otherAdmin->fresh()->role)->toBe(UserRole::Editor);
});

test('the last remaining admin cannot be deleted by another route', function () {
    $otherAdmin = User::factory()->admin()->create();

    $this->actingAs($otherAdmin)->delete(route('admin.users.destroy', $this->admin))->assertRedirect(route('admin.users.index'));
    $this->actingAs($otherAdmin)->delete(route('admin.users.destroy', $otherAdmin))->assertForbidden();

    expect(User::where('role', UserRole::Admin)->count())->toBe(1);
});

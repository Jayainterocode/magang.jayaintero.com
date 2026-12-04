<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UserRequest;
use App\Models\Program;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class UserController extends Controller
{
    public function index(): Response
    {
        $users = User::query()
            ->with('program:id,title')
            ->orderBy('role')
            ->orderBy('name')
            ->paginate(30)
            ->through(fn (User $user): array => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role_label' => $user->role->label(),
                'program' => $user->program?->title,
                'internship_ends_on' => $user->internship_ends_on?->translatedFormat('j M Y'),
            ]);

        return Inertia::render('Admin/Users/Index', [
            'users' => $users,
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Admin/Users/Form', [
            'user' => null,
            ...$this->formOptions(),
        ]);
    }

    public function store(UserRequest $request): RedirectResponse
    {
        User::create($this->attributesFrom($request));

        return to_route('admin.users.index')->with('status', 'Akun berhasil dibuat.');
    }

    public function edit(User $user): Response
    {
        return Inertia::render('Admin/Users/Form', [
            'user' => [
                ...$user->only('id', 'name', 'email', 'program_id'),
                'role' => $user->role->value,
                'internship_ends_on' => $user->internship_ends_on?->toDateString(),
            ],
            ...$this->formOptions(),
        ]);
    }

    public function update(UserRequest $request, User $user): RedirectResponse
    {
        $user->update($this->attributesFrom($request));

        return to_route('admin.users.index')->with('status', 'Akun berhasil diperbarui.');
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        abort_if($user->is($request->user()), 403, 'Akun yang sedang dipakai tidak bisa dihapus.');

        $user->delete();

        return to_route('admin.users.index')->with('status', 'Akun dihapus.');
    }

    /**
     * Internship fields only apply to interns; a blank password keeps the current one.
     *
     * @return array<string, mixed>
     */
    private function attributesFrom(UserRequest $request): array
    {
        $isIntern = $request->validated('role') === UserRole::Intern->value;

        $attributes = [
            ...$request->safe()->only('name', 'email', 'role'),
            'program_id' => $isIntern ? $request->validated('program_id') : null,
            'internship_ends_on' => $isIntern ? $request->validated('internship_ends_on') : null,
        ];

        if (filled($request->validated('password'))) {
            $attributes['password'] = $request->validated('password');
        }

        return $attributes;
    }

    /**
     * @return array{roles: list<array{value: string, label: string}>, programs: list<array{id: int, title: string}>}
     */
    private function formOptions(): array
    {
        return [
            'roles' => array_map(
                fn (UserRole $role): array => ['value' => $role->value, 'label' => $role->label()],
                UserRole::cases(),
            ),
            'programs' => Program::query()->orderBy('title')->get(['id', 'title'])->toArray(),
        ];
    }
}

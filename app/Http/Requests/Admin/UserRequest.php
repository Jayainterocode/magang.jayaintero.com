<?php

namespace App\Http\Requests\Admin;

use App\Enums\UserRole;
use App\Models\User;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\Validator;

class UserRequest extends FormRequest
{
    /**
     * Access is enforced by the `can:manage-recruitment` route middleware.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $user = $this->route('user');

        return [
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user)],
            'role' => ['required', Rule::enum(UserRole::class)],
            'password' => [$user ? 'nullable' : 'required', 'string', Password::defaults()],
            'program_id' => ['nullable', 'required_if:role,'.UserRole::Intern->value, 'integer', 'exists:programs,id'],
            'internship_ends_on' => ['nullable', 'date'],
        ];
    }

    /**
     * Keeps at least one admin, so recruitment and user management stay reachable.
     *
     * @return array<int, Closure>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $user = $this->route('user');

                $isDemotingLastAdmin = $user instanceof User
                    && $user->isAdmin()
                    && $this->input('role') !== UserRole::Admin->value
                    && User::query()->where('role', UserRole::Admin)->count() === 1;

                if ($isDemotingLastAdmin) {
                    $validator->errors()->add('role', 'Harus ada minimal satu admin. Jadikan akun lain admin terlebih dahulu.');
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => 'nama',
            'role' => 'peran',
            'password' => 'kata sandi',
            'program_id' => 'program magang',
            'internship_ends_on' => 'tanggal selesai magang',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'program_id.required_if' => 'Pilih program magang untuk akun peserta.',
        ];
    }
}

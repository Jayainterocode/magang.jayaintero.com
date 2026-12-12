<?php

namespace App\Http\Requests\Admin;

use App\Enums\PartnerType;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PartnerRequest extends FormRequest
{
    /**
     * Access is limited by the manage-content gate on the route group.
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
        return [
            'name' => ['required', 'string', 'max:150'],
            'type' => ['required', Rule::enum(PartnerType::class)],
            'description' => ['nullable', 'string', 'max:2000'],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'remove_logo' => ['boolean'],
            'website_url' => ['nullable', 'url:http,https', 'max:255'],
            'sort_order' => ['required', 'integer', 'between:0,999'],
            'is_published' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => 'nama',
            'type' => 'jenis kerja sama',
            'description' => 'deskripsi',
            'logo' => 'logo',
            'website_url' => 'website',
            'sort_order' => 'urutan',
        ];
    }
}

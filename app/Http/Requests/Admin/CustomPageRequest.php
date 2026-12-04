<?php

namespace App\Http\Requests\Admin;

use App\Models\Page;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CustomPageRequest extends FormRequest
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
        $page = $this->route('page');

        return [
            'title' => ['required', 'string', 'max:150'],
            'slug' => [
                'nullable',
                'string',
                'max:100',
                'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                Rule::unique('pages', 'slug')->ignore($page instanceof Page ? $page->id : null),
            ],
            'intro' => ['nullable', 'string', 'max:500'],
            'body' => ['nullable', 'string', 'max:50000', 'required_without:custom_html'],
            'custom_html' => ['nullable', 'string', 'max:100000'],
            'is_published' => ['boolean'],
            'show_in_menu' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'slug.regex' => 'Alamat halaman hanya boleh berisi huruf kecil, angka, dan tanda hubung.',
            'body.required_without' => 'Isi halaman atau HTML custom harus diisi salah satu.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'title' => 'judul',
            'slug' => 'alamat halaman',
            'intro' => 'pengantar',
            'body' => 'isi halaman',
            'custom_html' => 'HTML custom',
        ];
    }
}

<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class AppearanceRequest extends FormRequest
{
    /**
     * Internal paths start with "/", outside links with http(s)://.
     */
    private const LinkPattern = 'regex:/^(\/[^\s]*|https?:\/\/[^\s]+)$/';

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
            'nav_items' => ['nullable', 'array', 'max:10'],
            'nav_items.*.label' => ['required', 'string', 'max:40'],
            'nav_items.*.url' => ['required', 'string', 'max:255', self::LinkPattern],
            'nav_cta_label' => ['nullable', 'string', 'max:40', 'required_with:nav_cta_url'],
            'nav_cta_url' => ['nullable', 'string', 'max:255', 'required_with:nav_cta_label', self::LinkPattern],
            'footer_tagline' => ['nullable', 'string', 'max:300'],
            'footer_links' => ['nullable', 'array', 'max:12'],
            'footer_links.*.label' => ['required', 'string', 'max:60'],
            'footer_links.*.url' => ['required', 'string', 'max:255', self::LinkPattern],
            'footer_affiliation_title' => ['nullable', 'string', 'max:60'],
            'footer_copyright' => ['nullable', 'string', 'max:150'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nav_items.*.url.regex' => 'Link harus diawali / (halaman di website ini) atau https://.',
            'footer_links.*.url.regex' => 'Link harus diawali / (halaman di website ini) atau https://.',
            'nav_cta_url.regex' => 'Link harus diawali / (halaman di website ini) atau https://.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'nav_items' => 'menu navbar',
            'nav_items.*.label' => 'teks menu',
            'nav_items.*.url' => 'link menu',
            'nav_cta_label' => 'teks tombol',
            'nav_cta_url' => 'link tombol',
            'footer_tagline' => 'deskripsi footer',
            'footer_links' => 'link footer',
            'footer_links.*.label' => 'teks link',
            'footer_links.*.url' => 'link',
            'footer_affiliation_title' => 'judul afiliasi',
            'footer_copyright' => 'teks hak cipta',
        ];
    }
}

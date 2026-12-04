<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class PostRequest extends FormRequest
{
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
            'title' => ['required', 'string', 'max:150'],
            'category' => ['required', 'string', 'max:50'],
            'excerpt' => ['required', 'string', 'max:300'],
            'body' => ['required', 'string', 'max:50000'],
            'cover_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'cover_image_alt' => ['nullable', 'string', 'max:150'],
            'remove_cover_image' => ['boolean'],
            'is_published' => ['boolean'],
            'submit_for_review' => ['boolean'],
            'request_revision' => ['boolean'],
            'review_note' => ['nullable', 'string', 'max:2000', 'required_if_accepted:request_revision'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'title' => 'judul',
            'category' => 'kategori',
            'excerpt' => 'ringkasan',
            'body' => 'isi artikel',
            'cover_image' => 'gambar sampul',
            'cover_image_alt' => 'teks alternatif gambar',
            'review_note' => 'catatan revisi',
        ];
    }
}

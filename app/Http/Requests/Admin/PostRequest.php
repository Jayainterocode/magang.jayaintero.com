<?php

namespace App\Http\Requests\Admin;

use App\Models\Post;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class PostRequest extends FormRequest
{
    /**
     * Updates are checked against PostPolicy before validation runs, so an intern
     * gets a 403 on someone else's article whatever they send.
     */
    public function authorize(): bool
    {
        $post = $this->route('post');

        return $post instanceof Post ? $this->user()->can('update', $post) : true;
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
            'custom_html' => ['nullable', 'string', 'max:100000'],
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
            'custom_html' => 'HTML custom',
            'cover_image' => 'gambar sampul',
            'cover_image_alt' => 'teks alternatif gambar',
            'review_note' => 'catatan revisi',
        ];
    }
}

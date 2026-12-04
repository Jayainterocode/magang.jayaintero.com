<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CustomPageRequest;
use App\Models\Page;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Pages admins and editors create themselves, served at /halaman/{slug}.
 */
class CustomPageController extends Controller
{
    public function create(): Response
    {
        return Inertia::render('Admin/Pages/CustomForm', [
            'page' => null,
        ]);
    }

    public function store(CustomPageRequest $request): RedirectResponse
    {
        Page::create($this->attributes($request));

        return to_route('admin.pages.index')->with('status', 'Halaman berhasil dibuat.');
    }

    public function edit(Page $page): Response
    {
        abort_unless($page->isCustom(), 404);

        return Inertia::render('Admin/Pages/CustomForm', [
            'page' => $page->only('id', 'title', 'slug', 'intro', 'body', 'custom_html', 'is_published', 'show_in_menu'),
        ]);
    }

    public function update(CustomPageRequest $request, Page $page): RedirectResponse
    {
        abort_unless($page->isCustom(), 404);

        $attributes = $this->attributes($request);
        $attributes['slug'] ??= Page::uniqueSlugFor($attributes['title'], $page->id);

        $page->update($attributes);

        return to_route('admin.pages.index')->with('status', 'Halaman berhasil diperbarui.');
    }

    public function destroy(Page $page): RedirectResponse
    {
        abort_unless($page->isCustom(), 404);

        $page->delete();

        return to_route('admin.pages.index')->with('status', 'Halaman dihapus.');
    }

    /**
     * @return array{title: string, slug: ?string, intro: ?string, body: string, custom_html: ?string, is_published: bool, show_in_menu: bool}
     */
    private function attributes(CustomPageRequest $request): array
    {
        return [
            ...$request->safe()->only('title', 'slug', 'intro', 'custom_html'),
            'body' => (string) $request->validated('body'),
            'is_published' => $request->boolean('is_published'),
            'show_in_menu' => $request->boolean('show_in_menu'),
        ];
    }
}

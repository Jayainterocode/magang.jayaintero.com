<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Http\Seo\SeoMeta;
use App\Models\Page;
use App\Models\Partner;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class PageController extends Controller
{
    public function about(): Response
    {
        $page = Page::forKey('about');

        return Inertia::render('Public/About', [
            'page' => [
                'title' => $page->title,
                'intro' => $page->intro,
                'body_html' => Str::safeMarkdown($page->body),
                'custom_html' => $page->custom_html,
            ],
            'partners' => Partner::forPublic(),
        ])->withViewData('seo', new SeoMeta(title: $page->title, description: (string) ($page->intro ?: $page->body)));
    }

    public function show(Page $page): Response
    {
        abort_unless($page->isCustom() && $page->is_published, 404);

        return Inertia::render('Public/Pages/Show', [
            'page' => [
                'title' => $page->title,
                'intro' => $page->intro,
                'body_html' => filled($page->body) ? Str::safeMarkdown($page->body) : null,
                'custom_html' => $page->custom_html,
            ],
        ])->withViewData('seo', new SeoMeta(title: $page->title, description: (string) ($page->intro ?: $page->body)));
    }
}

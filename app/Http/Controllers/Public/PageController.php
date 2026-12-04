<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Http\Seo\SeoMeta;
use App\Models\Page;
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
            ],
        ])->withViewData('seo', new SeoMeta(title: $page->title, description: (string) ($page->intro ?: $page->body)));
    }
}

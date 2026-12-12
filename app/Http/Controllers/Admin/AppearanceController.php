<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AppearanceRequest;
use App\Models\Partner;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Navbar and footer content of the public website.
 */
class AppearanceController extends Controller
{
    public function edit(): Response
    {
        return Inertia::render('Admin/Appearance/Edit', [
            'layout' => Setting::layout(),
            'affiliates' => Partner::affiliates(),
        ]);
    }

    public function update(AppearanceRequest $request): RedirectResponse
    {
        Setting::store([
            'nav_items' => json_encode(array_values($request->validated('nav_items') ?? []), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'nav_cta_label' => $request->validated('nav_cta_label'),
            'nav_cta_url' => $request->validated('nav_cta_url'),
            'footer_tagline' => $request->validated('footer_tagline'),
            'footer_links' => json_encode(array_values($request->validated('footer_links') ?? []), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'footer_affiliation_title' => $request->validated('footer_affiliation_title'),
            'footer_copyright' => $request->validated('footer_copyright'),
        ]);

        return to_route('admin.appearance.edit')->with('status', 'Navbar dan footer disimpan.');
    }
}

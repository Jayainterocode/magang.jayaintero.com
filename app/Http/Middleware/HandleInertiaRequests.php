<?php

namespace App\Http\Middleware;

use App\Models\Page;
use App\Models\Partner;
use App\Models\Setting;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'auth' => [
                'user' => fn (): ?array => $request->user()?->only('id', 'name', 'email', 'role'),
                'canManageRecruitment' => fn (): bool => (bool) $request->user()?->can('manage-recruitment'),
                'canManageContent' => fn (): bool => (bool) $request->user()?->can('manage-content'),
            ],
            'contact' => fn (): array => Setting::contact(),
            'menuPages' => fn (): array => Page::menuLinks(),
            'layout' => fn (): array => [...Setting::layout(), 'affiliates' => Partner::affiliates()],
            'flash' => [
                'status' => fn (): ?string => $request->session()->get('status'),
            ],
        ];
    }
}

<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PartnerType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\PartnerRequest;
use App\Models\Partner;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class PartnerController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Admin/Partners/Index', [
            'partners' => Partner::query()
                ->withCount('programs')
                ->ordered()
                ->get()
                ->map(fn (Partner $partner): array => [
                    'id' => $partner->id,
                    'name' => $partner->name,
                    'type_label' => $partner->type->label(),
                    'logo_url' => $partner->logoUrl(),
                    'sort_order' => $partner->sort_order,
                    'is_published' => $partner->is_published,
                    'programs_count' => $partner->programs_count,
                ]),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Admin/Partners/Form', [
            'partner' => null,
            'types' => PartnerType::options(),
        ]);
    }

    public function store(PartnerRequest $request): RedirectResponse
    {
        Partner::create([
            ...$this->attributesFrom($request),
            'logo' => $this->storeLogo($request),
        ]);

        return to_route('admin.partners.index')->with('status', 'Mitra berhasil ditambahkan.');
    }

    public function edit(Partner $partner): Response
    {
        return Inertia::render('Admin/Partners/Form', [
            'partner' => [
                ...$partner->only('id', 'name', 'description', 'website_url', 'sort_order', 'is_published'),
                'type' => $partner->type->value,
                'logo_url' => $partner->logoUrl(),
            ],
            'types' => PartnerType::options(),
        ]);
    }

    public function update(PartnerRequest $request, Partner $partner): RedirectResponse
    {
        $attributes = $this->attributesFrom($request);

        if ($request->hasFile('logo') || $request->boolean('remove_logo')) {
            $this->deleteLogo($partner);
            $attributes['logo'] = $this->storeLogo($request);
        }

        $partner->update($attributes);

        return to_route('admin.partners.index')->with('status', 'Mitra berhasil diperbarui.');
    }

    /**
     * Programs run with this partner keep existing; their partner link is cleared.
     */
    public function destroy(Partner $partner): RedirectResponse
    {
        $this->deleteLogo($partner);
        $partner->delete();

        return to_route('admin.partners.index')->with('status', 'Mitra dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    private function attributesFrom(PartnerRequest $request): array
    {
        return [
            ...$request->safe()->only('name', 'type', 'description', 'website_url', 'sort_order'),
            'is_published' => $request->boolean('is_published'),
        ];
    }

    private function storeLogo(PartnerRequest $request): ?string
    {
        $path = $request->file('logo')?->store('partners', 'public');

        if ($path !== null) {
            Partner::tidyLogo($path);
        }

        return $path;
    }

    private function deleteLogo(Partner $partner): void
    {
        if ($partner->logo) {
            Storage::disk('public')->delete($partner->logo);
        }
    }
}

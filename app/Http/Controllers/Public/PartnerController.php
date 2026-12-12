<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Http\Seo\SeoMeta;
use App\Models\Partner;
use Inertia\Inertia;
use Inertia\Response;

class PartnerController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Public/Partners', [
            'partners' => Partner::forPublic(),
        ])->withViewData('seo', new SeoMeta(
            title: 'Kolaborasi & Mitra',
            description: 'Lembaga, sekolah, dan kampus yang bekerja sama dengan program magang Jaya Intero di Medan.',
        ));
    }
}

<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Default Site Settings
    |--------------------------------------------------------------------------
    |
    | Used until an admin saves a value on the "Pengaturan" screen, which
    | stores overrides in the settings table.
    |
    */

    'settings' => [
        'contact_instagram' => 'jayaintero.id',
        'contact_whatsapp' => '0821 6863 9543',
        'contact_youtube' => 'JAYA INTERO',
        'contact_address' => 'Jl. Ngumban Surbakti No.61 D, Medan Selayang',
        'registration_open' => '1',
        'application_custom_html' => null,

        // Navbar and footer, edited on the admin "Navbar & Footer" screen.
        // Link lists are stored as JSON: [{"label": "...", "url": "/..."}].
        'nav_items' => json_encode([
            ['label' => 'Program', 'url' => '/program'],
            ['label' => 'Tentang', 'url' => '/tentang'],
            ['label' => 'Artikel', 'url' => '/artikel'],
            ['label' => 'Galeri', 'url' => '/galeri'],
            ['label' => 'FAQ', 'url' => '/faq'],
            ['label' => 'Cek Status', 'url' => '/cek-status'],
        ]),
        'nav_cta_label' => 'Daftar Magang',
        'nav_cta_url' => '/daftar',
        'footer_tagline' => 'Belajar langsung di proyek renovasi, interior, dan material bangunan bersama tim Jaya Intero di Medan.',
        'footer_links' => json_encode([
            ['label' => 'Program Magang', 'url' => '/program'],
            ['label' => 'Kolaborasi & Mitra', 'url' => '/mitra'],
            ['label' => 'FAQ', 'url' => '/faq'],
            ['label' => 'Cek Status Lamaran', 'url' => '/cek-status'],
        ]),
        'footer_affiliation_title' => 'Berafiliasi dengan',
        'footer_copyright' => 'Jaya Intero. Semua hak dilindungi.',
    ],

];

<?php

namespace Database\Seeders;

use App\Enums\PartnerType;
use App\Models\Partner;
use Illuminate\Database\Seeder;

/**
 * The partners the internship works with today. Safe to run in production:
 * existing partners (matched by name) are left untouched, so edits made in
 * the admin are kept.
 */
class PartnerSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $partners = [
            [
                'name' => 'CV Upper Digital Agency',
                'type' => PartnerType::Collaborator,
                'description' => 'Mitra penyelenggara magang untuk jurusan RPL dan DKV. CV Upper Digital Agency memiliki SBU Non-Konstruksi Bidang Media & Multimedia, sehingga peserta dari jurusan tersebut terdaftar di bawah CV Upper Digital Agency.',
                'sort_order' => 0,
            ],
            ['name' => 'SMK Multi Karya', 'type' => PartnerType::School, 'description' => null, 'sort_order' => 10],
            ['name' => 'SMK Bina Grafika', 'type' => PartnerType::School, 'description' => null, 'sort_order' => 20],
            ['name' => 'SMK Telkom', 'type' => PartnerType::School, 'description' => null, 'sort_order' => 30],
        ];

        foreach ($partners as $partner) {
            Partner::query()->firstOrCreate(['name' => $partner['name']], [...$partner, 'is_published' => true]);
        }
    }
}

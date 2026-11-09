<?php

namespace Database\Seeders;

use App\Models\OrganizationMember;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Cache;

class OrganizationMemberSeeder extends Seeder
{
    public function run(): void
    {
        $members = [
            // Level 1: Pimpinan Utama
            [
                'name' => 'Minardi Soetomo',
                'position' => 'Hash Master (Ketua Umum)',
                'role_description' => 'Ketua Umum Samarinda Hash House Harriers Periode 2024-2027',
                'parent_position' => null,
            ],

            // Level 2: Wakil Ketua & Sekretaris
            [
                'name' => 'Haryanto Widjojo',
                'position' => 'Vice Master (Wakil Ketua I)',
                'role_description' => 'Wakil Ketua I / Koordinator Team Hare',
                'parent_position' => 'Hash Master (Ketua Umum)',
            ],
            [
                'name' => 'Veronika',
                'position' => 'Joint Master I (Wakil Ketua II)',
                'role_description' => 'Wakil Ketua II',
                'parent_position' => 'Hash Master (Ketua Umum)',
            ],
            [
                'name' => 'Handra Suryadinata',
                'position' => 'Joint Master II (Wakil Ketua III)',
                'role_description' => 'Wakil Ketua III',
                'parent_position' => 'Hash Master (Ketua Umum)',
            ],
            [
                'name' => 'Cohan Luchas',
                'position' => 'Hash Secretary (Wakil Ketua IV / Sekretaris Umum)',
                'role_description' => 'Wakil Ketua IV / Sekretaris Umum',
                'parent_position' => 'Hash Master (Ketua Umum)',
            ],

            // Bendahara
            [
                'name' => 'Mulyadi Widjojo',
                'position' => 'Bendahara',
                'role_description' => 'Bendahara I',
                'parent_position' => 'Hash Master (Ketua Umum)',
            ],
            [
                'name' => 'Natalia Rosalie',
                'position' => 'Bendahara',
                'role_description' => 'Bendahara II',
                'parent_position' => 'Hash Master (Ketua Umum)',
            ],

            // Dewan Penasihat
            [
                'name' => 'Amin Setiawan',
                'position' => 'Penasihat',
                'role_description' => 'Dewan Penasihat',
                'parent_position' => null,
            ],
            [
                'name' => 'Rudianto W',
                'position' => 'Penasihat',
                'role_description' => 'Dewan Penasihat',
                'parent_position' => null,
            ],
            [
                'name' => 'Alexander',
                'position' => 'Penasihat',
                'role_description' => 'Dewan Penasihat',
                'parent_position' => null,
            ],
            [
                'name' => 'H. Amin',
                'position' => 'Penasihat',
                'role_description' => 'Dewan Penasihat',
                'parent_position' => null,
            ],
            [
                'name' => 'Johan Lim',
                'position' => 'Penasihat',
                'role_description' => 'Dewan Penasihat',
                'parent_position' => null,
            ],
            [
                'name' => 'Ibu Bertine',
                'position' => 'Penasihat',
                'role_description' => 'Dewan Penasihat',
                'parent_position' => null,
            ],

            // Level 3: Ketua Seksi di bawah Vice Master
            [
                'name' => 'Arifin Heng',
                'position' => 'Ketua Seksi Hare',
                'role_description' => 'Ketua Seksi Hare (Wakil: Wiwi / Didi Gunawan)',
                'parent_position' => 'Vice Master (Wakil Ketua I)',
            ],
            [
                'name' => 'Joms Oentu',
                'position' => 'Ketua Seksi Operasional',
                'role_description' => 'Ketua Seksi Operasional',
                'parent_position' => 'Vice Master (Wakil Ketua I)',
            ],

            // Level 3: Ketua Seksi di bawah Joint Master I
            [
                'name' => 'Ko Asun',
                'position' => 'Ketua Seksi Konsumsi',
                'role_description' => 'Ketua Seksi Konsumsi (Minuman: Ko Asun, Makanan: Ibu Susi)',
                'parent_position' => 'Joint Master I (Wakil Ketua II)',
            ],
            [
                'name' => 'Sadeq',
                'position' => 'Ketua Seksi Acara',
                'role_description' => 'Ketua Seksi Acara',
                'parent_position' => 'Joint Master I (Wakil Ketua II)',
            ],
            [
                'name' => 'Dr. Yohanes',
                'position' => 'Ketua Seksi P3K',
                'role_description' => 'Ketua Seksi P3K',
                'parent_position' => 'Joint Master I (Wakil Ketua II)',
            ],
            [
                'name' => 'Pak Nofian',
                'position' => 'Ketua Seksi Kamtib',
                'role_description' => 'Ketua Seksi Kamtib',
                'parent_position' => 'Joint Master I (Wakil Ketua II)',
            ],

            // Level 3: Ketua Seksi di bawah Joint Master II
            [
                'name' => 'Johan Sugiarto',
                'position' => 'Ketua Seksi Sponsorship',
                'role_description' => 'Ketua Seksi Sponsorship',
                'parent_position' => 'Joint Master II (Wakil Ketua III)',
            ],
            [
                'name' => 'Narsono (Along)',
                'position' => 'Ketua Seksi Perlengkapan',
                'role_description' => 'Ketua Seksi Perlengkapan',
                'parent_position' => 'Joint Master II (Wakil Ketua III)',
            ],
            [
                'name' => 'Leny Ana',
                'position' => 'Ketua Seksi Marketing & Promosi',
                'role_description' => 'Ketua Seksi Marketing & Promosi',
                'parent_position' => 'Joint Master II (Wakil Ketua III)',
            ],
            [
                'name' => 'Akwang',
                'position' => 'Ketua Seksi Dokumentasi',
                'role_description' => 'Ketua Seksi Dokumentasi',
                'parent_position' => 'Joint Master II (Wakil Ketua III)',
            ],
            [
                'name' => 'Megawati (Ipao)',
                'position' => 'Ketua Seksi Merchandising',
                'role_description' => 'Ketua Seksi Merchandising',
                'parent_position' => 'Joint Master II (Wakil Ketua III)',
            ],

            // Level 3: Ketua Seksi di bawah Hash Secretary
            [
                'name' => 'San San',
                'position' => 'Ketua Seksi Pendaftaran Anggota',
                'role_description' => 'Ketua Seksi Pendaftaran Anggota',
                'parent_position' => 'Hash Secretary (Wakil Ketua IV / Sekretaris Umum)',
            ],
            [
                'name' => 'Pak Ferry',
                'position' => 'Ketua Seksi Legal',
                'role_description' => 'Ketua Seksi Legal',
                'parent_position' => 'Hash Secretary (Wakil Ketua IV / Sekretaris Umum)',
            ],
            [
                'name' => 'Glen Mario',
                'position' => 'Ketua Seksi Penghubung Lapangan',
                'role_description' => 'Ketua Seksi Penghubung Lapangan',
                'parent_position' => 'Hash Secretary (Wakil Ketua IV / Sekretaris Umum)',
            ],
        ];

        // Buat atau perbarui tiap posisi
        foreach ($members as $data) {
            $sortOrder = OrganizationMember::getOrderForPosition($data['position']);
            $level = OrganizationMember::getLevelForPosition($data['position']);

            $parent = null;
            if ($data['parent_position']) {
                $parent = OrganizationMember::where('position', $data['parent_position'])->first();
            }

            OrganizationMember::updateOrCreate(
                [
                    'name' => $data['name'],
                    'position' => $data['position'],
                ],
                [
                    'parent_id' => $parent?->id,
                    'role_description' => $data['role_description'],
                    'sort_order' => $sortOrder,
                    'level' => $level,
                    'is_active' => true,
                    'period_start' => '2024-01-01',
                    'period_end' => '2027-12-31',
                ]
            );
        }

        Cache::forget('api:org:tree');
        Cache::forget('api:org:tree:2024');
        Cache::forget('api:org:tree:2025');
        Cache::forget('api:org:tree:2026');
        Cache::forget('api:org:tree:2027');
        Cache::forget('api:org:years');
    }
}

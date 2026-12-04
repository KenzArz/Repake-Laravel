<?php

namespace Database\Seeders;

use App\Models\CodArea;
use Illuminate\Database\Seeder;

class CodAreaSeeder extends Seeder
{
    /**
     * Preset titik COD yang sama dengan tombol lokasi di instance produksi
     * (https://repake.dpdns.org). Koordinat memakai urutan GeoJSON
     * [longitude, latitude] seperti data boundary lainnya.
     *
     * @var array<int, array{name: string, city: string, province: string, lng: float, lat: float}>
     */
    private const AREAS = [
        [
            'name' => 'Kampus 1 Unsika (Telukjambe)',
            'city' => 'Karawang',
            'province' => 'Jawa Barat',
            'lng' => 107.3065,
            'lat' => -6.3236,
        ],
        [
            'name' => 'Kampus 2 Unsika',
            'city' => 'Karawang',
            'province' => 'Jawa Barat',
            'lng' => 107.3112,
            'lat' => -6.3298,
        ],
        [
            'name' => 'Galuh Mas Karawang',
            'city' => 'Karawang',
            'province' => 'Jawa Barat',
            'lng' => 107.2896,
            'lat' => -6.3269,
        ],
        [
            'name' => 'Telukjambe Timur',
            'city' => 'Karawang',
            'province' => 'Jawa Barat',
            'lng' => 107.3010,
            'lat' => -6.3250,
        ],
        [
            'name' => 'Klari',
            'city' => 'Karawang',
            'province' => 'Jawa Barat',
            'lng' => 107.3514,
            'lat' => -6.3489,
        ],
        [
            'name' => 'Karawang Barat',
            'city' => 'Karawang',
            'province' => 'Jawa Barat',
            'lng' => 107.2952,
            'lat' => -6.3023,
        ],
        [
            'name' => 'Bekasi',
            'city' => 'Bekasi',
            'province' => 'Jawa Barat',
            'lng' => 106.9756,
            'lat' => -6.2383,
        ],
    ];

    /**
     * Nama area lama yang berasal dari seeder versi sebelumnya. Dibersihkan
     * agar daftar preset benar-benar sama dengan produksi, tanpa menghapus
     * area yang dibuat pengguna lewat form produk.
     *
     * @var array<int, string>
     */
    private const LEGACY_NAMES = [
        'Kampus 1 UNSIKA Telukjambe',
        'Kampus 2 UNSIKA Klari',
        'Galuh Mas & Festive Walk',
        'Grand Metropolitan Bekasi',
        'Summarecon Mall Bekasi',
        'Dago & Simpang ITB',
        'Monas & Thamrin',
        'Blok M Hub',
        'BSD City & Gading Serpong',
        'Central Park & Neo Soho',
    ];

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $names = array_column(self::AREAS, 'name');

        CodArea::query()
            ->whereIn('name', self::LEGACY_NAMES)
            ->whereNotIn('name', $names)
            ->delete();

        foreach (self::AREAS as $area) {
            CodArea::updateOrCreate(
                ['name' => $area['name'], 'city' => $area['city']],
                [
                    'province' => $area['province'],
                    'boundary' => [
                        'type' => 'Point',
                        'coordinates' => [$area['lng'], $area['lat']],
                    ],
                ]
            );
        }
    }
}

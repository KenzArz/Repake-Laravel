<?php

namespace Database\Seeders;

use App\Models\Banner;
use Illuminate\Database\Seeder;

class BannerSeeder extends Seeder
{
    /**
     * Tiga banner promo yang tampil di beranda instance produksi
     * (https://repake.dpdns.org). Urutannya sama dengan carousel live:
     * promo utama, keyboard, lalu earbuds.
     */
    public function run(): void
    {
        $banners = [
            [
                'sort_order' => 1,
                'title' => 'Promo RePake #1',
                'image_path' => 'images/banners/repake-promo.webp',
                'alt_text' => 'Jual dan beli barang bekas jadi lebih mudah bersama RePake.',
                'is_active' => true,
            ],
            [
                'sort_order' => 2,
                'title' => 'Promo RePake #2',
                'image_path' => 'images/banners/keyboard.webp',
                'alt_text' => 'Keyboard mekanik preloved pilihan di RePake.',
                'is_active' => true,
            ],
            [
                'sort_order' => 3,
                'title' => 'Promo RePake #3',
                'image_path' => 'images/banners/earbuds.webp',
                'alt_text' => 'Earbuds preloved dengan harga ramah mahasiswa.',
                'is_active' => true,
            ],
        ];

        foreach ($banners as $banner) {
            Banner::updateOrCreate(
                ['sort_order' => $banner['sort_order']],
                $banner
            );
        }
    }
}

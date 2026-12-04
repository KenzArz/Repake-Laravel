<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\CodArea;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Contoh data yang diambil dari instance produksi https://repake.dpdns.org.
 *
 * Seeder ini sengaja tidak dipanggil DatabaseSeeder. Jalankan manual saat
 * butuh tampilan yang identik dengan produksi:
 *
 *     php artisan db:seed --class=ProductionSampleSeeder
 *
 * Foto, avatar, dan manifest aset disimpan di public/images/production/.
 * Nomor telepon dan email asli tidak diambil; email memakai domain
 * demo.repake.test agar tidak menabrak akun sungguhan.
 */
class ProductionSampleSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            CategorySeeder::class,
            CodAreaSeeder::class,
        ]);

        [$ale, $rafisyah] = $this->createSellers();
        $this->applyAdminAvatar();

        $categories = Category::query()->pluck('id', 'slug');
        $areas = CodArea::query()->pluck('id', 'name');
        $items = $this->productData();
        $total = count($items);

        foreach ($items as $index => $item) {
            // Urutan unggah dibuat bertingkat agar "terbaru" di beranda stabil.
            $createdAt = now()->subMinutes($total - $index);

            $product = Product::query()->forceCreate([
                'user_id' => $item['seller'] === 'ale' ? $ale->id : $rafisyah->id,
                'category_id' => $categories[$item['kategori']] ?? null,
                'judul' => $item['judul'],
                'harga' => $item['harga'],
                'kondisi' => $item['kondisi'],
                'status' => Product::STATUS_DIJUAL,
                'deskripsi' => $item['deskripsi'],
                'kota' => $item['kota'],
                'patokan_lokasi' => $item['patokan'],
                'is_negotiable' => true,
                'created_at' => $createdAt,
                'updated_at' => $createdAt,
            ]);

            foreach ($item['images'] as $urutan => $file) {
                $product->images()->create([
                    'path' => '/images/production/products/'.$file,
                    'is_cover' => $urutan === 0,
                    'urutan' => $urutan,
                ]);
            }

            $areaId = $areas[$item['cod_area']] ?? null;

            if ($areaId !== null) {
                $product->codAreas()->sync([$areaId]);
            }
        }
    }

    /**
     * Dua penjual yang memang ada di produksi, lengkap dengan avatar asli.
     *
     * @return array{0: User, 1: User}
     */
    private function createSellers(): array
    {
        $ale = User::query()->firstOrNew(['username' => '2410631170005']);

        if (! $ale->exists) {
            $ale->password = 'password';
        }

        $ale->forceFill([
            'name' => '5A ALE AWALUDIN WALID',
            'email' => '2410631170005@demo.repake.test',
            'email_verified_at' => $ale->email_verified_at ?? now(),
            'avatar' => '/images/production/avatars/seller-5a-ale.webp',
            'kota' => 'Jakarta',
            'role' => User::ROLE_MAHASISWA,
            'is_banned' => false,
        ])->save();

        $rafisyah = User::query()->firstOrNew(['username' => '2410631170091']);

        if (! $rafisyah->exists) {
            $rafisyah->password = 'password';
        }

        $rafisyah->forceFill([
            'name' => 'Muhammad Rafisyah Rizkiyawan',
            'email' => '2410631170091@demo.repake.test',
            'email_verified_at' => $rafisyah->email_verified_at ?? now(),
            'avatar' => '/images/production/avatars/seller-muhammad-rafisyah.webp',
            'kota' => 'Karawang',
            'role' => User::ROLE_MAHASISWA,
            'is_banned' => false,
        ])->save();

        return [$ale, $rafisyah];
    }

    /**
     * Avatar "Admin RePake" di produksi berasal dari kartu ulasan. Kalau
     * instance ini sudah punya admin tanpa avatar, pasang foto aslinya.
     * Avatar admin yang sudah diatur tidak pernah ditimpa.
     */
    private function applyAdminAvatar(): void
    {
        User::query()
            ->where('role', User::ROLE_ADMIN)
            ->whereNull('avatar')
            ->update(['avatar' => '/images/production/avatars/admin-repake.webp']);
    }

    /**
     * Delapan produk yang sedang tayang di produksi. Harga, kondisi,
     * deskripsi, kota, dan titik COD disalin apa adanya. Area COD dipetakan
     * ke preset terdekat karena navbar hanya menampilkan tujuh preset live.
     *
     * @return array<int, array{
     *     seller: string,
     *     kategori: string,
     *     judul: string,
     *     harga: int,
     *     kondisi: string,
     *     deskripsi: string,
     *     kota: string,
     *     patokan: ?string,
     *     cod_area: ?string,
     *     images: array<int, string>
     * }>
     */
    private function productData(): array
    {
        return [
            [
                'seller' => 'ale',
                'kategori' => 'elektronik',
                'judul' => 'Arduino Uno',
                'harga' => 10_000,
                'kondisi' => 'Bekas pakai',
                'deskripsi' => 'Arduino Uno masih layak pakai',
                'kota' => 'Karawang',
                'patokan' => 'Warungbambu',
                'cod_area' => 'Karawang Barat',
                'images' => ['arduino-uno-1.webp', 'arduino-uno-2.webp'],
            ],
            [
                'seller' => 'ale',
                'kategori' => 'perabot',
                'judul' => 'Botol Stanley',
                'harga' => 600_000,
                'kondisi' => 'Seperti baru',
                'deskripsi' => 'Botol Stanley ini digunakan untuk menadahkan Air minum dan juga untuk menambahkan Status Sosial kepada orang-orang di sekitar',
                'kota' => 'Kondangjaya',
                'patokan' => 'Tokma Kondang',
                'cod_area' => 'Karawang Barat',
                'images' => ['botol-stanley-1.webp'],
            ],
            [
                'seller' => 'ale',
                'kategori' => 'buku',
                'judul' => 'Buku Novel "Seporsi Mie Ayam Sebelum Mati"',
                'harga' => 80_000,
                'kondisi' => 'Bekas pakai',
                'deskripsi' => 'Sebuah Novel yang menceritakan Seseorang yang bernama Ale dengan kehidupan yang suram nya',
                'kota' => 'Sukaharja',
                'patokan' => 'Singaperbangsa University of Karawang',
                'cod_area' => 'Telukjambe Timur',
                'images' => ['buku-novel-seporsi-mie-ayam-1.webp'],
            ],
            [
                'seller' => 'ale',
                'kategori' => 'buku',
                'judul' => 'Buku Random',
                'harga' => 50_000,
                'kondisi' => 'Bekas pakai',
                'deskripsi' => 'Buku ini akan di kirim secara Randomize, yang diartikan akan dikirim tema buku yang acak',
                'kota' => 'Wanasari',
                'patokan' => "The People's Cafe",
                'cod_area' => 'Telukjambe Timur',
                'images' => ['buku-random-1.webp'],
            ],
            [
                'seller' => 'ale',
                'kategori' => 'elektronik',
                'judul' => 'Dyson Hair Dryer',
                'harga' => 5_000_000,
                'kondisi' => 'Dirawat dengan baik',
                'deskripsi' => 'The Dyson Supersonic hair dryers are engineered for fast drying and precision styling without extreme heat damage',
                'kota' => 'Jakarta',
                'patokan' => 'Mall of Indonesia',
                'cod_area' => null,
                'images' => ['dyson-hair-dryer-1.webp'],
            ],
            [
                'seller' => 'rafisyah',
                'kategori' => 'lainnya',
                'judul' => 'gantungan kunci study club limited edition',
                'harga' => 20_000,
                'kondisi' => 'Seperti baru',
                'deskripsi' => 'lucuuuuuuuu',
                'kota' => 'Telukjambe',
                'patokan' => 'Mahkota Regency',
                'cod_area' => 'Telukjambe Timur',
                'images' => ['gantungan-kunci-study-club-1.webp', 'gantungan-kunci-study-club-2.webp'],
            ],
            [
                'seller' => 'rafisyah',
                'kategori' => 'elektronik',
                'judul' => 'laptop gaming rog ram 64gb',
                'harga' => 800_000,
                'kondisi' => 'Seperti baru',
                'deskripsi' => 'masih gacor',
                'kota' => 'Jakarta',
                'patokan' => null,
                'cod_area' => null,
                'images' => ['laptop-gaming-rog-1.webp'],
            ],
            [
                'seller' => 'ale',
                'kategori' => 'pakaian',
                'judul' => 'Sandal Crocs Ber-Merk',
                'harga' => 1_050_000,
                'kondisi' => 'Bekas pakai',
                'deskripsi' => 'Kondisi masih oke, masih mulus, cuman ada baret sedikit di bagian belakang',
                'kota' => 'Warungbambu',
                'patokan' => 'Grand Villa Karawang',
                'cod_area' => 'Karawang Barat',
                'images' => ['sandal-crocs-1.webp'],
            ],
        ];
    }
}

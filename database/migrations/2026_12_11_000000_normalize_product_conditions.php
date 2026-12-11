<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Menyeragamkan nilai kondisi lama ke daftar yang dipakai form dan filter.
     *
     * DemoSeeder lama sempat menulis "Layak pakai", sementara form hanya
     * menerima "Bekas pakai". Tanpa normalisasi, produk lama tidak akan
     * muncul saat pengguna memfilter kondisi dari aplikasi mobile.
     */
    public function up(): void
    {
        DB::table('products')
            ->where('kondisi', 'Layak pakai')
            ->update(['kondisi' => 'Bekas pakai']);
    }

    public function down(): void
    {
        // Tidak bisa dibalik: "Bekas pakai" juga nilai sah, sehingga rollback
        // tidak dapat membedakan data lama dari data baru.
    }
};

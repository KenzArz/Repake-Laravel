<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class AdminSeeder extends Seeder
{
    /**
     * Buat akun admin berdasarkan email dari environment.
     *
     * Tidak ada email atau password default yang bisa ditebak. Bila
     * ADMIN_EMAIL kosong, seeder dilewati. Password acak dibuat saat akun
     * pertama kali dibuat; admin produksi masuk lewat Google UNSIKA yang
     * emailnya sudah terdaftar, bukan lewat password ini.
     */
    public function run(): void
    {
        $adminEmail = config('repake.admin_email');

        if (blank($adminEmail)) {
            $this->command?->warn('ADMIN_EMAIL belum diatur. Seeder admin dilewati.');

            return;
        }

        $admin = User::firstOrNew(['email' => $adminEmail]);

        if (! $admin->exists) {
            $admin->name = 'Admin RePake';
            $admin->password = filled(config('repake.admin_password'))
                ? config('repake.admin_password')
                : Str::password(32);
            $admin->email_verified_at = now();
        }

        $admin->role = User::ROLE_ADMIN;
        $admin->is_banned = false;
        $admin->save();
    }
}

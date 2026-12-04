<?php

namespace App\Http\Controllers\Demo;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Throwable;

/**
 * Tombol "Reset Data Demo" pada panel juri.
 *
 * Reset berjalan tanpa DDL: data demo dihapus lalu diisi ulang dalam satu
 * transaksi oleh `demo:reset`. Karena tabel `users` ikut dikosongkan, baris
 * admin yang sedang login (beserta UUID-nya) hilang. Controller ini login
 * ulang ke admin hasil seed sebelum mengarahkan juri ke dashboard.
 */
class DemoResetController extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        abort_unless(config('demo.enabled'), 404);

        abort_if(app()->isProduction(), 404);

        $user = $request->user();
        $adminEmail = config('demo.personas.admin');

        abort_unless(
            $user !== null && $adminEmail !== null && $user->email === $adminEmail,
            403,
            'Hanya persona admin yang boleh mereset data demo.',
        );

        if (function_exists('set_time_limit')) {
            set_time_limit(120);
        }

        try {
            $exitCode = Artisan::call('demo:reset', ['--force' => true]);
        } catch (Throwable $e) {
            report($e);

            return back()->with('error', 'Reset data demo gagal dijalankan. Data lama tidak diubah, silakan coba lagi.');
        }

        if ($exitCode !== 0) {
            return back()->with('error', 'Reset data demo gagal dijalankan. Data lama tidak diubah, silakan coba lagi.');
        }

        // `demo:reset` menghapus lalu membuat ulang seluruh user demo, sehingga
        // baris admin yang sedang login sudah tidak ada. Ambil admin hasil seed
        // dan bangun sesi baru agar juri tidak terlempar sebagai tamu.
        $admin = User::query()->where('email', $adminEmail)->first();

        if ($admin === null) {
            return redirect()
                ->route('home')
                ->with('error', 'Data demo sudah direset, tetapi akun admin demo tidak ditemukan. Jalankan seeder demo.');
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        Auth::login($admin, true);
        $request->session()->regenerate();
        $request->session()->put('user_profile', [
            'name' => $admin->name,
            'email' => $admin->email,
            'username' => $admin->username,
            'kota' => $admin->kota ?: 'Karawang',
            'avatar' => $admin->avatar_url,
            'is_verified' => true,
        ]);

        return redirect()
            ->route('admin.dashboard')
            ->with('info', 'Data demo berhasil direset ke kondisi awal.');
    }
}

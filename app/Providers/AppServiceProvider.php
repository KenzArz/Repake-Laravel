<?php

namespace App\Providers;

use App\Services\CodAreaPresetService;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Tangkap N+1 di lingkungan non-produksi (aturan db-performance).
        Model::preventLazyLoading(! app()->isProduction());

        // Resources API tidak membungkus ulang dalam key "data"; envelope
        // { data, message, meta } disusun manual lewat App\Support\ApiResponse.
        JsonResource::withoutWrapping();

        $this->registerRateLimiters();

        // Preset lokasi navbar dan API memakai builder yang sama agar daftar
        // kota tidak pernah menyimpang dari tabel cod_areas.
        View::composer('components.navbar-user', function ($view): void {
            $view->with('locationPresets', app(CodAreaPresetService::class)->navbar());
        });
    }

    /**
     * Batas laju per fitur. Kunci memakai ID pengguna untuk request
     * terautentikasi agar satu IP bersama (mis. kampus) tidak saling
     * menghabiskan kuota, dan IP untuk request tamu.
     *
     * Guard `sanctum` dibaca eksplisit karena endpoint publik tidak memakai
     * middleware auth; tanpa itu token Bearer tidak pernah terlihat.
     */
    private function registerRateLimiters(): void
    {
        $userOf = fn (Request $request) => $request->user('sanctum');

        $byUserOrIp = fn (Request $request): string => (string) (
            $userOf($request)?->getAuthIdentifier() ?? $request->ip()
        );

        RateLimiter::for('auth', fn (Request $request): Limit => Limit::perMinute(10)->by((string) $request->ip()));
        RateLimiter::for('demo-login', fn (Request $request): Limit => Limit::perMinute(30)->by((string) $request->ip()));
        RateLimiter::for('demo-reset', fn (Request $request): Limit => Limit::perMinute(6)->by($byUserOrIp($request)));
        RateLimiter::for('public-browse', fn (Request $request): Limit => Limit::perMinute(60)->by((string) $request->ip()));
        RateLimiter::for('search', fn (Request $request): Limit => Limit::perMinute(60)->by((string) $request->ip()));

        // Tamu 60/menit per IP; pengguna login 120/menit per akun. Kuota chat
        // 120/menit tetap bermakna karena api sudah dinaikkan untuk user login.
        RateLimiter::for('api', function (Request $request) use ($userOf): Limit {
            $user = $userOf($request);

            return $user !== null
                ? Limit::perMinute(120)->by((string) $user->getAuthIdentifier())
                : Limit::perMinute(60)->by((string) $request->ip());
        });

        RateLimiter::for('chat', fn (Request $request): Limit => Limit::perMinute(120)->by($byUserOrIp($request)));
        RateLimiter::for('location', fn (Request $request): Limit => Limit::perMinute(30)->by($byUserOrIp($request)));
    }
}

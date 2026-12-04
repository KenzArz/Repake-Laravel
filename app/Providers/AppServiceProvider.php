<?php

namespace App\Providers;

use App\Models\CodArea;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Cache;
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

        // Preset lokasi navbar diambil dari tabel cod_areas agar tidak ada
        // daftar kota hardcode yang bisa menyimpang dari data COD.
        View::composer('components.navbar-user', function ($view): void {
            $presets = Cache::remember(CodArea::LOCATION_PRESETS_CACHE_KEY, 3600, function (): array {
                return CodArea::query()
                    ->orderBy('city')
                    ->orderBy('name')
                    ->get()
                    ->map(function (CodArea $area): array {
                        $point = is_array($area->boundary) ? ($area->boundary['coordinates'] ?? null) : null;

                        return [
                            'label' => $area->name,
                            'lat' => $point[1] ?? null,
                            'lng' => $point[0] ?? null,
                        ];
                    })
                    ->filter(fn (array $preset): bool => $preset['lat'] !== null && $preset['lng'] !== null)
                    ->values()
                    ->all();
            });

            $view->with('locationPresets', $presets);
        });
    }

    /**
     * Batas laju per fitur. Kunci memakai ID pengguna untuk request
     * terautentikasi agar satu IP bersama (mis. kampus) tidak saling
     * menghabiskan kuota, dan IP untuk request tamu.
     */
    private function registerRateLimiters(): void
    {
        $byUserOrIp = fn (Request $request): string => (string) ($request->user()?->getAuthIdentifier() ?? $request->ip());

        RateLimiter::for('auth', fn (Request $request): Limit => Limit::perMinute(10)->by((string) $request->ip()));
        RateLimiter::for('demo-login', fn (Request $request): Limit => Limit::perMinute(30)->by((string) $request->ip()));
        RateLimiter::for('demo-reset', fn (Request $request): Limit => Limit::perMinute(6)->by($byUserOrIp($request)));
        RateLimiter::for('public-browse', fn (Request $request): Limit => Limit::perMinute(60)->by((string) $request->ip()));
        RateLimiter::for('search', fn (Request $request): Limit => Limit::perMinute(60)->by((string) $request->ip()));
        RateLimiter::for('api', fn (Request $request): Limit => Limit::perMinute(60)->by($byUserOrIp($request)));
        RateLimiter::for('chat', fn (Request $request): Limit => Limit::perMinute(120)->by($byUserOrIp($request)));
        RateLimiter::for('location', fn (Request $request): Limit => Limit::perMinute(30)->by($byUserOrIp($request)));
    }
}

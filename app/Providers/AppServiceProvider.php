<?php

namespace App\Providers;

use App\Models\CodArea;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Cache;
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
}

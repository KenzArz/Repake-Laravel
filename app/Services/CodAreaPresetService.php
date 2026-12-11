<?php

namespace App\Services;

use App\Models\CodArea;
use Illuminate\Support\Facades\Cache;

/**
 * Sumber tunggal preset lokasi COD.
 *
 * Web (navbar) dan API memakai builder yang sama agar daftar lokasi tidak
 * pernah menyimpang. Cache dibersihkan oleh model saat area disimpan/dihapus.
 */
class CodAreaPresetService
{
    private const CACHE_TTL = 3600;

    /**
     * Preset lengkap untuk API.
     *
     * @return array<int, array{id: int, name: string, city: string, province: string, lat: float, lng: float}>
     */
    public function api(): array
    {
        return array_map(fn (array $preset): array => [
            'id' => $preset['id'],
            'name' => $preset['name'],
            'city' => $preset['city'],
            'province' => $preset['province'],
            'lat' => $preset['lat'],
            'lng' => $preset['lng'],
        ], $this->presets());
    }

    /**
     * Preset ringkas untuk navbar web.
     *
     * @return array<int, array{label: string, lat: float, lng: float}>
     */
    public function navbar(): array
    {
        return array_map(fn (array $preset): array => [
            'label' => $preset['label'],
            'lat' => $preset['lat'],
            'lng' => $preset['lng'],
        ], $this->presets());
    }

    /**
     * @return array<int, array{id: int, label: string, name: string, city: string, province: string, lat: float, lng: float}>
     */
    private function presets(): array
    {
        return Cache::remember(CodArea::LOCATION_PRESETS_CACHE_KEY, self::CACHE_TTL, function (): array {
            return CodArea::query()
                ->orderBy('city')
                ->orderBy('name')
                ->get()
                ->map(function (CodArea $area): array {
                    $point = is_array($area->boundary) ? ($area->boundary['coordinates'] ?? null) : null;

                    return [
                        'id' => (int) $area->id,
                        'label' => $area->name,
                        'name' => $area->name,
                        'city' => $area->city,
                        'province' => $area->province,
                        'lat' => $point[1] ?? null,
                        'lng' => $point[0] ?? null,
                    ];
                })
                ->filter(fn (array $preset): bool => $preset['lat'] !== null && $preset['lng'] !== null)
                ->values()
                ->all();
        });
    }
}

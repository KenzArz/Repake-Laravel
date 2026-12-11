<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\CodAreaPresetService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CodAreaController extends Controller
{
    public function __construct(private readonly CodAreaPresetService $presets) {}

    /**
     * Preset area COD untuk filter lokasi di aplikasi mobile.
     */
    public function index(Request $request): JsonResponse
    {
        $city = trim((string) $request->query('city', ''));

        $presets = collect($this->presets->api())
            ->when($city !== '', fn ($items) => $items->filter(
                fn (array $preset): bool => mb_strtolower($preset['city']) === mb_strtolower($city),
            ))
            ->values()
            ->all();

        return ApiResponse::success($presets);
    }
}

<?php

use App\Models\CodArea;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;

uses(RefreshDatabase::class);

beforeEach(function () {
    config(['cache.default' => 'array']);
});

function makeCodArea(array $overrides = []): CodArea
{
    return CodArea::create(array_merge([
        'name' => 'Area Uji',
        'city' => 'Karawang',
        'province' => 'Jawa Barat',
        'boundary' => ['type' => 'Point', 'coordinates' => [107.3, -6.3]],
    ], $overrides));
}

test('creating a cod area clears the location preset cache', function () {
    Cache::put(CodArea::LOCATION_PRESETS_CACHE_KEY, ['stale'], 3600);

    makeCodArea();

    expect(Cache::has(CodArea::LOCATION_PRESETS_CACHE_KEY))->toBeFalse();
});

test('updating a cod area clears the location preset cache', function () {
    $area = makeCodArea();
    Cache::put(CodArea::LOCATION_PRESETS_CACHE_KEY, ['stale'], 3600);

    $area->update(['name' => 'Area Baru']);

    expect(Cache::has(CodArea::LOCATION_PRESETS_CACHE_KEY))->toBeFalse();
});

test('deleting a cod area clears the location preset cache', function () {
    $area = makeCodArea();
    Cache::put(CodArea::LOCATION_PRESETS_CACHE_KEY, ['stale'], 3600);

    $area->delete();

    expect(Cache::has(CodArea::LOCATION_PRESETS_CACHE_KEY))->toBeFalse();
});

test('the navbar rebuilds location presets after a cod area changes', function () {
    makeCodArea(['name' => 'Area Lama']);

    $this->get(route('home'))->assertOk();

    expect(Cache::has(CodArea::LOCATION_PRESETS_CACHE_KEY))->toBeTrue();

    makeCodArea(['name' => 'Area Baru', 'city' => 'Bekasi']);

    expect(Cache::has(CodArea::LOCATION_PRESETS_CACHE_KEY))->toBeFalse();

    $this->get(route('home'))->assertOk();

    $presets = Cache::get(CodArea::LOCATION_PRESETS_CACHE_KEY);

    expect(collect($presets)->pluck('label'))
        ->toContain('Area Lama')
        ->toContain('Area Baru');
});

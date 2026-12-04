<?php

use App\Models\CodArea;
use App\Models\Product;
use App\Models\User;
use App\Services\ProductLocationService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->location = new ProductLocationService;
    $this->seller = User::factory()->create();
});

/**
 * Tempelkan satu area COD berkoordinat ke produk agar jarak bisa dihitung.
 */
function locationProductAt(Product $product, float $lat, float $lng): Product
{
    $area = CodArea::create([
        'name' => 'Area '.$product->judul,
        'city' => $product->kota ?? 'Karawang',
        'province' => 'Jawa Barat',
        'boundary' => ['coordinates' => [$lng, $lat]],
    ]);

    $product->codAreas()->attach($area->id);

    return $product->load('codAreas');
}

test('resolve target uses preset coordinates and keywords', function () {
    $target = $this->location->resolveTarget('Kampus 1 Unsika', null, null);

    expect($target['lat'])->toBe(-6.3236)
        ->and($target['lng'])->toBe(107.3065)
        ->and($target['keywords'])->toContain('unsika', 'telukjambe');
});

test('resolve target keeps explicit coordinates over preset coordinates', function () {
    $target = $this->location->resolveTarget('Kampus 1 Unsika', -6.1, 107.1);

    expect($target['lat'])->toBe(-6.1)
        ->and($target['lng'])->toBe(107.1);
});

test('resolve target splits comma separated labels into keywords', function () {
    $target = $this->location->resolveTarget('Cikampek, Karawang', null, null);

    expect($target['keywords'])->toContain('cikampek', 'karawang');
});

test('resolve target reads keywords inside parentheses', function () {
    $target = $this->location->resolveTarget('Area Kampus (Telukjambe)', null, null);

    expect($target['keywords'])->toContain('telukjambe');
});

test('normalize fills missing location keys', function () {
    expect($this->location->normalize(['kota' => '  Tanah Abang  ']))->toBe([
        'kota' => 'Tanah Abang',
        'lat' => null,
        'lng' => null,
    ]);
});

test('normalize handles non array payloads and numeric coordinates', function () {
    expect($this->location->normalize(null))->toBe([
        'kota' => null,
        'lat' => null,
        'lng' => null,
    ])->and($this->location->normalize(['kota' => '', 'lat' => '-6.2', 'lng' => '107.3']))->toBe([
        'kota' => null,
        'lat' => -6.2,
        'lng' => 107.3,
    ]);
});

test('matches keywords against city, landmark, and cod area names', function () {
    $product = Product::factory()->create([
        'user_id' => $this->seller->id,
        'kota' => 'Cikampek',
        'patokan_lokasi' => 'Dekat pasar pagi',
    ]);

    $area = CodArea::create([
        'name' => 'Cikampek Kota',
        'city' => 'Karawang',
        'province' => 'Jawa Barat',
        'boundary' => null,
    ]);

    $product->codAreas()->attach($area->id);
    $product->load('codAreas');

    expect($this->location->matchesKeywords($product, ['pasar']))->toBeTrue()
        ->and($this->location->matchesKeywords($product, ['cikampek']))->toBeTrue()
        ->and($this->location->matchesKeywords($product, ['bandung']))->toBeFalse();
});

test('distance is null without a target or coordinates', function () {
    $product = Product::factory()->create(['user_id' => $this->seller->id]);

    expect($this->location->distanceKm($product, null, null))->toBeNull()
        ->and($this->location->distanceKm($product->load('codAreas'), -6.3, 107.3))->toBeNull();
});

test('distance ignores zero coordinates', function () {
    $product = locationProductAt(
        Product::factory()->create(['user_id' => $this->seller->id]),
        0.0,
        0.0,
    );

    expect($this->location->distanceKm($product, -6.3, 107.3))->toBeNull();
});

test('distance is rounded to one decimal place', function () {
    $product = locationProductAt(
        Product::factory()->create(['user_id' => $this->seller->id]),
        -6.12,
        107.3,
    );

    $distance = $this->location->distanceKm($product, -6.3, 107.3);

    expect($distance)->toBeFloat()
        ->and($distance)->toBe(round($distance, 1))
        ->and($distance)->toBeGreaterThan(19.0)
        ->and($distance)->toBeLessThan(21.0);
});

test('rank nearby honors the radius argument', function () {
    $near = locationProductAt(Product::factory()->create([
        'user_id' => $this->seller->id,
        'judul' => 'Produk Dekat',
        'kota' => 'Entah',
    ]), -6.12, 107.3);

    $far = locationProductAt(Product::factory()->create([
        'user_id' => $this->seller->id,
        'judul' => 'Produk Jauh',
        'kota' => 'Jauh',
    ]), -5.4, 107.3);

    $target = $this->location->resolveTarget('Jauh', -6.3, 107.3);
    $products = collect([$near, $far]);

    $wide = $this->location->rankNearby($products, $target, 25.0, 2);
    $narrow = $this->location->rankNearby($products, $target, 10.0, 2);

    expect($wide->pluck('id')->all())->toBe([$near->id, $far->id])
        ->and($narrow->pluck('id')->all())->toBe([$far->id, $near->id]);
});

test('paginate slices the collection and keeps the query string', function () {
    $paginator = $this->location->paginate(collect(range(1, 25)), 10, 3, '/products');

    expect($paginator->total())->toBe(25)
        ->and($paginator->perPage())->toBe(10)
        ->and($paginator->currentPage())->toBe(3)
        ->and($paginator->items())->toBe([21, 22, 23, 24, 25])
        ->and($paginator->path())->toBe('/products');
});

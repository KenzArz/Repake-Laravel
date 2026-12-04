<?php

use App\Models\Category;
use App\Models\CodArea;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seller = User::factory()->create();
});

/**
 * Tempelkan satu area COD berkoordinat ke produk agar jarak bisa dihitung.
 */
function listingProductAt(Product $product, float $lat, float $lng): Product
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

test('listing shows products from the database', function () {
    Product::factory()->create(['user_id' => $this->seller->id, 'judul' => 'Produk Listing Alpha']);

    $this->get(route('products.index'))
        ->assertOk()
        ->assertSee('Produk Listing Alpha');
});

test('listing searches by keyword', function () {
    Product::factory()->create(['user_id' => $this->seller->id, 'judul' => 'Sepeda Lipat Murah']);
    Product::factory()->create(['user_id' => $this->seller->id, 'judul' => 'Meja Belajar Kayu']);

    $this->get(route('products.index', ['q' => 'sepeda']))
        ->assertOk()
        ->assertSee('Sepeda Lipat Murah')
        ->assertDontSee('Meja Belajar Kayu');
});

test('listing filters by category', function () {
    $elektronik = Category::factory()->create(['slug' => 'elektronik', 'name' => 'Elektronik']);
    Product::factory()->create(['user_id' => $this->seller->id, 'category_id' => $elektronik->id, 'judul' => 'Kamera Tua']);

    $this->get(route('products.index', ['kategori' => 'elektronik']))
        ->assertOk()
        ->assertSee('Kamera Tua');
});

test('listing survives a partial user_location session', function () {
    $this->withSession(['user_location' => ['kota' => 'Tanah Abang']])
        ->get(route('products.index'))
        ->assertOk();
});

test('listing keeps coordinates when the same city is filtered again', function () {
    $this->get(route('products.index', [
        'kota' => 'Karawang',
        'lat' => -6.3,
        'lng' => 107.3,
    ]))->assertOk();

    $this->get(route('products.index', ['kota' => 'Karawang', 'sort' => 'termurah']))
        ->assertOk();

    expect(session('user_location'))->toBe([
        'kota' => 'Karawang',
        'lat' => -6.3,
        'lng' => 107.3,
    ]);
});

test('listing ignores array location parameters', function () {
    $this->get(route('products.index').'?kota[]=Karawang&lat[]=-6.3&lng[]=107.3')
        ->assertOk();
});

test('listing filters by every part of a comma separated location label', function () {
    Product::factory()->create([
        'user_id' => $this->seller->id,
        'judul' => 'Produk Cikampek',
        'kota' => 'Cikampek',
    ]);
    Product::factory()->create([
        'user_id' => $this->seller->id,
        'judul' => 'Produk Bandung',
        'kota' => 'Bandung',
    ]);

    $this->get(route('products.index', ['kota' => 'Cikampek, Karawang']))
        ->assertOk()
        ->assertSee('Produk Cikampek')
        ->assertDontSee('Produk Bandung');
});

test('listing applies the radius filter to products with coordinates', function () {
    $near = listingProductAt(Product::factory()->create([
        'user_id' => $this->seller->id,
        'judul' => 'Produk Dekat',
        'kota' => 'Entah',
    ]), -6.32, 107.30);

    listingProductAt(Product::factory()->create([
        'user_id' => $this->seller->id,
        'judul' => 'Produk Jauh',
        'kota' => 'Entah Juga',
    ]), -6.30, 106.30);

    $response = $this->get(route('products.index', ['kota' => 'Karawang', 'radius' => 10]))->assertOk();

    expect($response->viewData('products')->getCollection()->pluck('id')->all())
        ->toBe([$near->id]);
});

test('listing sorts products by distance when requested', function () {
    $near = listingProductAt(Product::factory()->create([
        'user_id' => $this->seller->id,
        'judul' => 'Produk Dekat',
        'kota' => 'Entah',
    ]), -6.32, 107.30);

    $far = listingProductAt(Product::factory()->create([
        'user_id' => $this->seller->id,
        'judul' => 'Produk Jauh',
        'kota' => 'Entah Juga',
    ]), -6.30, 106.30);

    $response = $this->get(route('products.index', ['sort' => 'terdekat']))->assertOk();

    expect($response->viewData('products')->getCollection()->pluck('id')->all())
        ->toBe([$near->id, $far->id]);
});

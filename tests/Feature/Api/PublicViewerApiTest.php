<?php

use App\Models\Category;
use App\Models\CodArea;
use App\Models\Favorite;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

function makeViewerProduct(User $seller, array $overrides = []): Product
{
    Storage::fake('public');

    $product = Product::factory()->for($seller, 'seller')->create($overrides);

    ProductImage::create([
        'product_id' => $product->id,
        'path' => 'products/viewer.webp',
        'is_cover' => true,
        'urutan' => 0,
    ]);

    return $product;
}

function bearerFor(User $user): array
{
    return ['Authorization' => 'Bearer '.$user->createToken('test')->plainTextToken];
}

test('token bearer mengisi is_favorite pada home', function () {
    $seller = User::factory()->create();
    $viewer = User::factory()->create();
    $product = makeViewerProduct($seller);
    Favorite::create(['user_id' => $viewer->id, 'product_id' => $product->id]);

    $this->withHeaders(bearerFor($viewer))
        ->getJson('/api/v1/home')
        ->assertOk()
        ->assertJsonPath('data.latest.0.is_favorite', true);
});

test('token bearer mengisi is_favorite dan viewer pada listing', function () {
    $seller = User::factory()->create();
    $viewer = User::factory()->create();
    $product = makeViewerProduct($seller);
    Favorite::create(['user_id' => $viewer->id, 'product_id' => $product->id]);

    $this->withHeaders(bearerFor($viewer))
        ->getJson('/api/v1/products')
        ->assertOk()
        ->assertJsonPath('data.0.is_favorite', true)
        ->assertJsonPath('data.0.id', $product->id);
});

test('pemilik dapat membuka detail produk draft lewat token bearer', function () {
    $seller = User::factory()->create();
    $product = makeViewerProduct($seller, ['status' => Product::STATUS_DRAFT]);

    $this->withHeaders(bearerFor($seller))
        ->getJson('/api/v1/products/'.$product->id)
        ->assertOk()
        ->assertJsonPath('data.id', $product->id)
        ->assertJsonPath('data.viewer.is_owner', true);
});

test('pembeli dengan order dapat membuka detail produk terjual', function () {
    $seller = User::factory()->create();
    $buyer = User::factory()->create();
    $product = makeViewerProduct($seller, ['status' => Product::STATUS_TERJUAL]);

    Order::factory()->selesai()->create([
        'buyer_id' => $buyer->id,
        'seller_id' => $seller->id,
        'product_id' => $product->id,
    ]);

    $this->withHeaders(bearerFor($buyer))
        ->getJson('/api/v1/products/'.$product->id)
        ->assertOk()
        ->assertJsonPath('data.viewer.has_order', true);
});

test('detail produk draft tetap tersembunyi tanpa token', function () {
    $seller = User::factory()->create();
    $product = makeViewerProduct($seller, ['status' => Product::STATUS_DRAFT]);

    $this->getJson('/api/v1/products/'.$product->id)->assertStatus(404);
});

test('token bearer mengisi is_favorite pada produk serupa', function () {
    $seller = User::factory()->create();
    $viewer = User::factory()->create();
    $category = Category::factory()->create();

    $main = makeViewerProduct($seller, ['category_id' => $category->id]);
    $similar = makeViewerProduct($seller, ['category_id' => $category->id]);
    Favorite::create(['user_id' => $viewer->id, 'product_id' => $similar->id]);

    $this->withHeaders(bearerFor($viewer))
        ->getJson('/api/v1/products/'.$main->id)
        ->assertOk()
        ->assertJsonPath('data.similar.0.id', $similar->id)
        ->assertJsonPath('data.similar.0.is_favorite', true);
});

test('ulasan produk draft tidak bocor ke tamu', function () {
    $seller = User::factory()->create();
    $product = makeViewerProduct($seller, ['status' => Product::STATUS_DRAFT]);

    $this->getJson('/api/v1/products/'.$product->id.'/reviews')->assertStatus(404);
});

test('cod areas mengembalikan preset dengan koordinat dan filter kota', function () {
    CodArea::create([
        'name' => 'Kampus 1 Unsika',
        'city' => 'Karawang',
        'province' => 'Jawa Barat',
        'boundary' => ['type' => 'Point', 'coordinates' => [107.3065, -6.3236]],
    ]);
    CodArea::create([
        'name' => 'Kampus 2 Unsika',
        'city' => 'Karawang',
        'province' => 'Jawa Barat',
        'boundary' => ['type' => 'Point', 'coordinates' => [107.2, -6.4]],
    ]);
    CodArea::create([
        'name' => 'Area Purwakarta',
        'city' => 'Purwakarta',
        'province' => 'Jawa Barat',
        'boundary' => ['type' => 'Point', 'coordinates' => [107.4, -6.5]],
    ]);

    $this->getJson('/api/v1/cod-areas')
        ->assertOk()
        ->assertJsonCount(3, 'data')
        ->assertJsonPath('data.0.name', 'Kampus 1 Unsika')
        ->assertJsonPath('data.0.city', 'Karawang')
        ->assertJsonPath('data.0.lat', -6.3236)
        ->assertJsonPath('data.0.lng', 107.3065);

    $this->getJson('/api/v1/cod-areas?city=Purwakarta')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.city', 'Purwakarta');
});

test('kontrak kondisi sama antara home, filter, dan form produk', function () {
    $seller = User::factory()->create();
    $category = Category::factory()->create(['slug' => 'elektronik']);
    makeViewerProduct($seller, [
        'category_id' => $category->id,
        'kondisi' => 'Bekas pakai',
    ]);

    $this->getJson('/api/v1/home')
        ->assertOk()
        ->assertJsonPath('data.conditions', Product::CONDITIONS);

    $this->getJson('/api/v1/products?kondisi[]='.urlencode('Bekas pakai'))
        ->assertOk()
        ->assertJsonCount(1, 'data');
});

test('kuota api dipisah per pengguna meskipun berasal dari IP yang sama', function () {
    RateLimiter::for('api', fn (Request $request): Limit => Limit::perMinute(1)->by(
        (string) ($request->user('sanctum')?->getAuthIdentifier() ?? $request->ip())
    ));

    $first = User::factory()->create();
    $second = User::factory()->create();

    $this->withHeaders(bearerFor($first))->getJson('/api/v1/me')->assertOk();
    $this->withHeaders(bearerFor($first))->getJson('/api/v1/me')->assertStatus(429);

    // Guard Sanctum menyimpan user per instans; reset agar request berikutnya
    // benar-benar dievaluasi sebagai pengguna lain, seperti request nyata.
    Auth::forgetGuards();

    $this->withHeaders(bearerFor($second))->getJson('/api/v1/me')->assertOk();
});

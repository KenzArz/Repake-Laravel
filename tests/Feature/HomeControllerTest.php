<?php

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

test('home lists products and categories from the database', function () {
    $seller = User::factory()->create();
    $category = Category::factory()->create();
    $product = Product::factory()->create([
        'user_id' => $seller->id,
        'category_id' => $category->id,
        'judul' => 'Produk Nyata Dari Database',
    ]);

    $this->get(route('home'))
        ->assertOk()
        ->assertSee('Produk Nyata Dari Database')
        ->assertSee($category->name);
});

test('home filters products by active category', function () {
    $seller = User::factory()->create();
    $elektronik = Category::factory()->create(['slug' => 'elektronik', 'name' => 'Elektronik']);
    $pakaian = Category::factory()->create(['slug' => 'pakaian', 'name' => 'Pakaian']);

    Product::factory()->create(['user_id' => $seller->id, 'category_id' => $elektronik->id, 'judul' => 'Laptop Unik']);
    Product::factory()->create(['user_id' => $seller->id, 'category_id' => $pakaian->id, 'judul' => 'Jaket Unik']);

    $this->get(route('home', ['kategori' => 'elektronik']))
        ->assertOk()
        ->assertSee('Laptop Unik')
        ->assertDontSee('Jaket Unik');
});

test('home lists categories in the configured display order', function () {
    $urutan = ['Elektronik', 'Pakaian', 'Perabot', 'Olahraga', 'Buku', 'Hobi', 'Otomotif', 'Lainnya'];

    foreach ($urutan as $i => $name) {
        Category::factory()->create([
            'name' => $name,
            'slug' => Str::slug($name),
            'sort_order' => $i + 1,
        ]);
    }

    $response = $this->get(route('home'))->assertOk();

    $posisi = array_map(
        fn (string $name): int => strpos($response->getContent(), '>'.$name.'<'),
        $urutan,
    );

    // Semua kategori harus tampil dan urutannya menaik dari kiri ke kanan.
    foreach ($posisi as $index => $pos) {
        expect($pos)->not->toBeFalse("Kategori {$urutan[$index]} tidak tampil di home.");
    }

    $sorted = $posisi;
    sort($sorted);

    expect($posisi)->toBe($sorted);
});

test('home survives a partial user_location session', function () {
    // Session lama hanya menyimpan kota tanpa lat/lng. Beranda tidak boleh
    // melempar "Undefined array key lat" saat menghitung produk terdekat.
    $this->withSession(['user_location' => ['kota' => 'Tanah Abang']])
        ->get(route('home'))
        ->assertOk();
});

test('home nearby matches products from a comma separated location label', function () {
    $seller = User::factory()->create();
    $product = Product::factory()->create([
        'user_id' => $seller->id,
        'judul' => 'Produk Cikampek',
        'kota' => 'Cikampek',
    ]);

    $response = $this->get(route('home', ['kota' => 'Cikampek, Karawang']))->assertOk();

    expect($response->viewData('nearby')->pluck('id'))->toContain($product->id);
});

test('home uses the profile city as a personalization fallback', function () {
    $user = User::factory()->create(['kota' => 'Karawang']);
    $seller = User::factory()->create();

    $matching = Product::factory()->create([
        'user_id' => $seller->id,
        'judul' => 'Produk Karawang Lama',
        'kota' => 'Karawang',
    ]);
    $matching->forceFill(['created_at' => now()->subDays(3)])->save();

    Product::factory()->count(4)->create([
        'user_id' => $seller->id,
        'kota' => 'Bandung',
    ]);

    $response = $this->actingAs($user)->get(route('home'))->assertOk();

    expect($response->viewData('nearby')->pluck('id'))->toContain($matching->id);
});

test('home respects an explicit location reset', function () {
    $user = User::factory()->create(['kota' => 'Karawang']);
    $seller = User::factory()->create();

    $matching = Product::factory()->create([
        'user_id' => $seller->id,
        'judul' => 'Produk Karawang Lama',
        'kota' => 'Karawang',
    ]);
    $matching->forceFill(['created_at' => now()->subDays(3)])->save();

    Product::factory()->count(4)->create([
        'user_id' => $seller->id,
        'kota' => 'Bandung',
    ]);

    $response = $this->actingAs($user)
        ->withSession(['user_location' => ['kota' => null, 'lat' => null, 'lng' => null]])
        ->get(route('home'))
        ->assertOk();

    expect($response->viewData('nearby')->pluck('id'))->not->toContain($matching->id);
});

test('home ignores array location parameters', function () {
    $this->get(route('home').'?kota[]=Karawang&lat[]=-6.3&lng[]=107.3')
        ->assertOk();
});

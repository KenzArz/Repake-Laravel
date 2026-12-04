<?php

use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\Report;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    $seller = User::factory()->create();
    $category = Category::factory()->create();

    $this->product = Product::factory()->create([
        'user_id' => $seller->id,
        'category_id' => $category->id,
    ]);
});

test('user can view product detail page', function () {
    $response = $this->get($this->product->detailUrl());

    $response->assertStatus(200);
    $response->assertSee('Detail Produk');
    $response->assertSee('Chat Penjual');
    $response->assertSee('Laporkan');
});

test('product marked as non-negotiable still shows the offer form', function () {
    $this->product->update(['is_negotiable' => false]);

    $this->actingAs(User::factory()->create())
        ->get($this->product->detailUrl())
        ->assertOk()
        ->assertSee('Tawar Harga')
        ->assertDontSee('Penjual tidak menerima tawaran harga');
});

test('returns 404 for non-existent product', function () {
    $response = $this->get(route('products.show', 99999));

    $response->assertRedirect(route('home'))->assertSessionHas('error');
});

test('suspended product is hidden from guests but visible to its owner', function () {
    $this->product->update(['status' => Product::STATUS_DITANGGUIHKAN]);

    $this->get($this->product->detailUrl())
        ->assertRedirect(route('home'))
        ->assertSessionHas('error');

    $this->actingAs(User::find($this->product->user_id))
        ->get($this->product->detailUrl())
        ->assertOk()
        ->assertSee('Ditangguhkan');
});

test('sold product is hidden from guests but visible to its owner', function () {
    $this->product->update(['status' => Product::STATUS_TERJUAL]);

    $this->get($this->product->detailUrl())
        ->assertRedirect(route('home'))
        ->assertSessionHas('error');

    $this->actingAs(User::find($this->product->user_id))
        ->get($this->product->detailUrl())
        ->assertOk();
});

test('sold product stays visible to the buyer who ordered it', function () {
    $this->product->update(['status' => Product::STATUS_TERJUAL]);

    $buyer = User::factory()->create();
    Order::factory()->selesai()->create([
        'seller_id' => $this->product->user_id,
        'buyer_id' => $buyer->id,
        'product_id' => $this->product->id,
    ]);

    $this->actingAs($buyer)
        ->get($this->product->detailUrl())
        ->assertOk()
        ->assertSee('Ulasan Produk');
});

test('product from a banned seller is hidden from guests', function () {
    User::whereKey($this->product->user_id)->update(['is_banned' => true]);

    $this->get($this->product->detailUrl())
        ->assertRedirect(route('home'))
        ->assertSessionHas('error');
});

test('authenticated user can submit report for a product', function () {
    Storage::fake('local');

    $reporter = User::factory()->create();
    $response = $this->actingAs($reporter)
        ->post(route('products.report', $this->product->id), [
            'alasan' => 'penipuan',
            'keterangan' => 'Barang ini terindikasi penipuan dan mencurigakan.',
            'bukti' => UploadedFile::fake()->image('bukti.jpg'),
        ]);

    $response->assertRedirect();
    $response->assertSessionHas('success');

    $this->assertDatabaseHas('reports', [
        'product_id' => $this->product->id,
        'reporter_id' => $reporter->id,
        'alasan' => 'penipuan',
        'keterangan' => 'Barang ini terindikasi penipuan dan mencurigakan.',
        'status' => Report::STATUS_PENDING,
    ]);

    expect(Report::first()?->bukti)->not->toBeNull();
});

test('guest cannot submit a report', function () {
    $response = $this->post(route('products.report', $this->product->id), [
        'alasan' => 'penipuan',
        'keterangan' => 'Barang ini terindikasi penipuan.',
    ]);

    $response->assertRedirect();
    $this->assertDatabaseCount('reports', 0);
});

test('product owner cannot report their own product', function () {
    $owner = User::find($this->product->user_id);

    $response = $this->actingAs($owner)
        ->post(route('products.report', $this->product->id), [
            'alasan' => 'penipuan',
            'keterangan' => 'Produk saya sendiri.',
        ]);

    $response->assertRedirect(route('home'))->assertSessionHas('error');
    $this->assertDatabaseCount('reports', 0);
});

test('validates report form input', function () {
    $response = $this->actingAs(User::factory()->create())
        ->post(route('products.report', $this->product->id), [
            'alasan' => 'invalid_reason',
            'keterangan' => '',
        ]);

    $response->assertSessionHasErrors(['alasan', 'keterangan']);
});

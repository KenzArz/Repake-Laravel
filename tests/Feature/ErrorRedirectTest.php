<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;

uses(RefreshDatabase::class);

test('unknown web pages are redirected home with an error toast', function () {
    $this->get('/halaman-yang-tidak-ada')
        ->assertRedirect(route('home'))
        ->assertSessionHas('error', 'Halaman atau data yang Anda cari tidak ditemukan.');
});

test('missing products are redirected home instead of showing the default 404 page', function () {
    $this->get('/produk/tidak-ada')
        ->assertRedirect(route('home'))
        ->assertSessionHas('error');
});

test('forbidden admin pages are redirected home with an error toast', function () {
    $this->actingAs(User::factory()->create(['role' => User::ROLE_MAHASISWA]))
        ->get(route('admin.dashboard'))
        ->assertRedirect(route('home'))
        ->assertSessionHas('error');
});

test('unsupported methods are redirected home with a warning toast', function () {
    $this->get(route('demo.login', ['persona' => 'pembeli']))
        ->assertRedirect(route('home'))
        ->assertSessionHas('warning');
});

test('failed form submissions return to the previous local page', function () {
    $this->actingAs(User::factory()->create())
        ->from(route('products.index'))
        ->post(route('products.report', '1'), [
            'alasan' => 'penipuan',
            'keterangan' => 'Barang ini terindikasi penipuan.',
        ])
        ->assertRedirect(route('products.index'))
        ->assertSessionHas('error');
});

test('api errors keep their json status and payload', function () {
    $this->getJson('/api/v1/sellers/tidak-ada')
        ->assertNotFound()
        ->assertJsonStructure(['message']);
});

test('requests that explicitly accept json keep the original status', function () {
    $this->get('/produk/tidak-ada', ['Accept' => 'application/json'])
        ->assertNotFound();
});

test('server errors are redirected home when debugging is off', function () {
    config(['app.debug' => false]);

    Route::get('/uji-error-server', function () {
        throw new RuntimeException('boom');
    });

    $this->get('/uji-error-server')
        ->assertRedirect(route('home'))
        ->assertSessionHas('error', 'Terjadi kesalahan pada server. Silakan coba lagi.');
});

test('server errors keep the debug page when debugging is on', function () {
    config(['app.debug' => true]);

    Route::get('/uji-error-server-debug', function () {
        throw new RuntimeException('boom');
    });

    $this->get('/uji-error-server-debug')->assertStatus(500);
});

<?php

use App\Models\Report;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

test('legacy public evidence is moved to the private disk', function () {
    Storage::fake('public');
    Storage::fake('local');

    Report::factory()->create(['bukti' => 'reports/bukti.jpg']);
    Storage::disk('public')->put('reports/bukti.jpg', 'gambar');

    $this->artisan('reports:migrate-evidence')
        ->expectsOutputToContain('1 dipindahkan')
        ->assertSuccessful();

    Storage::disk('local')->assertExists('reports/bukti.jpg');
    Storage::disk('public')->assertMissing('reports/bukti.jpg');
});

test('evidence that is already private is left untouched', function () {
    Storage::fake('public');
    Storage::fake('local');

    Report::factory()->create(['bukti' => 'reports/bukti.jpg']);
    Storage::disk('local')->put('reports/bukti.jpg', 'gambar');

    $this->artisan('reports:migrate-evidence')
        ->expectsOutputToContain('1 sudah privat')
        ->assertSuccessful();

    Storage::disk('local')->assertExists('reports/bukti.jpg');
});

test('dry run reports the move without touching files', function () {
    Storage::fake('public');
    Storage::fake('local');

    Report::factory()->create(['bukti' => 'reports/bukti.jpg']);
    Storage::disk('public')->put('reports/bukti.jpg', 'gambar');

    $this->artisan('reports:migrate-evidence', ['--dry-run' => true])
        ->expectsOutputToContain('Simulasi selesai')
        ->assertSuccessful();

    Storage::disk('local')->assertMissing('reports/bukti.jpg');
    Storage::disk('public')->assertExists('reports/bukti.jpg');
});

test('reports without evidence are ignored', function () {
    Storage::fake('public');
    Storage::fake('local');

    Report::factory()->create(['bukti' => null]);

    $this->artisan('reports:migrate-evidence')
        ->expectsOutputToContain('0 dipindahkan, 0 sudah privat, 0 tidak ditemukan')
        ->assertSuccessful();
});

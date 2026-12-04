<?php

use App\Models\CodArea;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\User;
use Database\Seeders\ProductionSampleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('production sample seeder mirrors the live catalog', function () {
    $this->seed(ProductionSampleSeeder::class);

    expect(CodArea::count())->toBe(7)
        ->and(Product::count())->toBe(8)
        ->and(ProductImage::count())->toBe(10)
        ->and(User::query()->whereNotNull('avatar')->count())->toBe(2);

    $arduino = Product::query()->where('judul', 'Arduino Uno')->sole();

    expect($arduino->images)->toHaveCount(2)
        ->and($arduino->images->first()->is_cover)->toBeTrue()
        ->and($arduino->images->first()->path)->toBe('/images/production/products/arduino-uno-1.webp')
        ->and($arduino->codAreas->pluck('name')->all())->toBe(['Karawang Barat']);

    foreach (ProductImage::query()->pluck('path') as $path) {
        expect(file_exists(public_path(ltrim($path, '/'))))->toBeTrue();
    }
});

test('production sample seeder keeps the live cod area presets', function () {
    $this->seed(ProductionSampleSeeder::class);

    expect(CodArea::query()->orderBy('name')->pluck('name')->all())->toBe([
        'Bekasi',
        'Galuh Mas Karawang',
        'Kampus 1 Unsika (Telukjambe)',
        'Kampus 2 Unsika',
        'Karawang Barat',
        'Klari',
        'Telukjambe Timur',
    ]);
});

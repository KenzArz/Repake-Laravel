<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Facades\Cache;

class CodArea extends Model
{
    use HasFactory;

    /**
     * Cache preset lokasi; dibersihkan setiap area berubah.
     *
     * Nilai key dinaikkan saat bentuk data berubah agar cache lama tidak
     * mengembalikan struktur yang tidak lengkap.
     */
    public const LOCATION_PRESETS_CACHE_KEY = 'cod_area_presets_v2';

    /**
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'city',
        'province',
        'boundary',
    ];

    protected static function booted(): void
    {
        static::saved(fn () => Cache::forget(self::LOCATION_PRESETS_CACHE_KEY));
        static::deleted(fn () => Cache::forget(self::LOCATION_PRESETS_CACHE_KEY));
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'boundary' => 'array',
        ];
    }

    /**
     * Relasi ke produk yang melayani area COD ini
     */
    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class, 'product_cod_areas', 'cod_area_id', 'product_id');
    }
}

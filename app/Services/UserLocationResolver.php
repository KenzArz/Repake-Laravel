<?php

namespace App\Services;

use Illuminate\Http\Request;

/**
 * Satu-satunya tempat menentukan lokasi aktif sebuah request web.
 *
 * Urutan prioritas:
 * 1. Query string (?kota=...&lat=...&lng=...), lalu disimpan ke session.
 * 2. Session user_location (pilihan eksplisit pengguna).
 * 3. Kota profil, hanya jika pemanggil meminta fallback personalisasi.
 *
 * Session sengaja dipakai sebagai penyimpanan sementara: koordinat tidak
 * dipersist ke database dan ikut hilang saat logout/session kedaluwarsa.
 */
final class UserLocationResolver
{
    /**
     * Label yang berarti "tidak ada lokasi dipilih".
     *
     * @var array<int, string>
     */
    private const RESET_LABELS = ['pilih lokasimu', 'semua lokasi'];

    public function __construct(
        private readonly ProductLocationService $location,
    ) {}

    /**
     * @param  bool  $profileFallback  Beranda memakai kota profil sebagai acuan
     *                                 personalisasi; katalog tidak, karena kota
     *                                 profil tidak boleh menyaring produk diam-diam.
     * @return array{kota: ?string, lat: ?float, lng: ?float}
     */
    public function resolve(Request $request, bool $profileFallback = false): array
    {
        if ($request->query->has('kota')) {
            return $this->fromQuery($request);
        }

        if (session()->has('user_location')) {
            return $this->location->normalize(session('user_location'));
        }

        return $profileFallback
            ? $this->fromProfile($request)
            : $this->emptyLocation();
    }

    /**
     * Apakah label ini berarti "hapus lokasi" (termasuk string kosong).
     */
    public function isResetLabel(?string $label): bool
    {
        $label = trim((string) $label);

        return $label === '' || in_array(mb_strtolower($label), self::RESET_LABELS, true);
    }

    /**
     * @return array{kota: ?string, lat: ?float, lng: ?float}
     */
    private function fromQuery(Request $request): array
    {
        $raw = $request->query('kota');
        $rawCity = is_string($raw) ? trim($raw) : '';

        if ($this->isResetLabel($rawCity)) {
            // Simpan penanda kosong secara eksplisit. Bedanya dengan menghapus
            // session: beranda tahu pengguna sudah menekan reset dan berhenti
            // memakai kota profil sebagai acuan personalisasi.
            $this->remember($this->emptyLocation());

            return $this->emptyLocation();
        }

        $existing = $this->location->normalize(session('user_location'));
        $sameCity = $existing['kota'] !== null && strcasecmp($existing['kota'], $rawCity) === 0;

        $lat = $this->coordinate($request->query('lat'), 90.0);
        $lng = $this->coordinate($request->query('lng'), 180.0);

        $location = [
            'kota' => $rawCity,
            // Filter ulang dengan kota yang sama tidak boleh menghapus presisi
            // GPS yang sudah tersimpan (mis. saat ganti kategori/harga).
            'lat' => $lat ?? ($sameCity ? $existing['lat'] : null),
            'lng' => $lng ?? ($sameCity ? $existing['lng'] : null),
        ];

        $this->remember($location);

        return $location;
    }

    /**
     * @return array{kota: ?string, lat: ?float, lng: ?float}
     */
    private function fromProfile(Request $request): array
    {
        $city = $request->user()?->kota ?? session('user_profile.kota');
        $city = is_string($city) ? trim($city) : '';

        if ($this->isResetLabel($city)) {
            return $this->emptyLocation();
        }

        // Koordinat profil tidak pernah dipersist, jadi hanya kota yang dipakai.
        return ['kota' => $city, 'lat' => null, 'lng' => null];
    }

    /**
     * Ambil koordinat numerik yang masih masuk rentang geografis.
     */
    private function coordinate(mixed $value, float $limit): ?float
    {
        if (! is_numeric($value)) {
            return null;
        }

        $coordinate = (float) $value;

        return abs($coordinate) <= $limit ? $coordinate : null;
    }

    /**
     * @param  array{kota: ?string, lat: ?float, lng: ?float}  $location
     */
    private function remember(array $location): void
    {
        // SESSION_DRIVER=database, jadi hindari UPDATE yang tidak perlu pada
        // setiap request filter yang nilainya sama.
        if (session('user_location') != $location) {
            session()->put('user_location', $location);
        }
    }

    /**
     * @return array{kota: null, lat: null, lng: null}
     */
    private function emptyLocation(): array
    {
        return ['kota' => null, 'lat' => null, 'lng' => null];
    }
}

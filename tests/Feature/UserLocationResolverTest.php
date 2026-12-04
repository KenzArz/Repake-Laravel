<?php

use App\Models\User;
use App\Services\UserLocationResolver;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->resolver = app(UserLocationResolver::class);
});

function locationRequest(array $query = [], ?User $user = null): Request
{
    $request = Request::create('/products', 'GET', $query);

    if ($user !== null) {
        $request->setUserResolver(fn (): User => $user);
    }

    return $request;
}

test('query location is stored with its coordinates', function () {
    $location = $this->resolver->resolve(locationRequest([
        'kota' => 'Karawang',
        'lat' => '-6.3',
        'lng' => '107.3',
    ]));

    expect($location)->toBe([
        'kota' => 'Karawang',
        'lat' => -6.3,
        'lng' => 107.3,
    ])->and(session('user_location'))->toBe($location);
});

test('coordinates are reused when the same city is filtered again', function () {
    session()->put('user_location', ['kota' => 'Karawang', 'lat' => -6.3, 'lng' => 107.3]);

    $location = $this->resolver->resolve(locationRequest(['kota' => 'karawang', 'sort' => 'termurah']));

    expect($location)->toBe([
        'kota' => 'karawang',
        'lat' => -6.3,
        'lng' => 107.3,
    ]);
});

test('coordinates are dropped when the city changes', function () {
    session()->put('user_location', ['kota' => 'Karawang', 'lat' => -6.3, 'lng' => 107.3]);

    $location = $this->resolver->resolve(locationRequest(['kota' => 'Bekasi']));

    expect($location)->toBe([
        'kota' => 'Bekasi',
        'lat' => null,
        'lng' => null,
    ]);
});

test('reset labels store an explicit empty location', function (string $label) {
    session()->put('user_location', ['kota' => 'Karawang', 'lat' => -6.3, 'lng' => 107.3]);

    $location = $this->resolver->resolve(locationRequest(['kota' => $label]));

    expect($location)->toBe(['kota' => null, 'lat' => null, 'lng' => null])
        ->and(session()->has('user_location'))->toBeTrue()
        ->and(session('user_location'))->toBe(['kota' => null, 'lat' => null, 'lng' => null]);
})->with(['', 'Pilih Lokasimu', 'Semua Lokasi', '  pilih lokasimu  ']);

test('array query parameters are treated as a reset instead of crashing', function () {
    $location = $this->resolver->resolve(locationRequest([
        'kota' => ['Karawang'],
        'lat' => ['-6.3'],
        'lng' => ['107.3'],
    ]));

    expect($location)->toBe(['kota' => null, 'lat' => null, 'lng' => null]);
});

test('out of range coordinates are ignored', function () {
    $location = $this->resolver->resolve(locationRequest([
        'kota' => 'Karawang',
        'lat' => '999',
        'lng' => '-200',
    ]));

    expect($location)->toBe([
        'kota' => 'Karawang',
        'lat' => null,
        'lng' => null,
    ]);
});

test('legacy partial session is normalized on read', function () {
    session()->put('user_location', ['kota' => 'Tanah Abang']);

    expect($this->resolver->resolve(locationRequest()))->toBe([
        'kota' => 'Tanah Abang',
        'lat' => null,
        'lng' => null,
    ]);
});

test('profile city is only used when the caller opts in', function () {
    $user = User::factory()->create(['kota' => 'Karawang']);
    $request = locationRequest(user: $user);

    expect($this->resolver->resolve($request))->toBe(['kota' => null, 'lat' => null, 'lng' => null])
        ->and($this->resolver->resolve($request, profileFallback: true))->toBe([
            'kota' => 'Karawang',
            'lat' => null,
            'lng' => null,
        ]);
});

test('an explicit reset blocks the profile fallback', function () {
    $user = User::factory()->create(['kota' => 'Karawang']);
    session()->put('user_location', ['kota' => null, 'lat' => null, 'lng' => null]);

    expect($this->resolver->resolve(locationRequest(user: $user), profileFallback: true))
        ->toBe(['kota' => null, 'lat' => null, 'lng' => null]);
});

test('reset labels are recognized case insensitively', function () {
    expect($this->resolver->isResetLabel(''))->toBeTrue()
        ->and($this->resolver->isResetLabel('  SEMUA LOKASI '))->toBeTrue()
        ->and($this->resolver->isResetLabel('Pilih Lokasimu'))->toBeTrue()
        ->and($this->resolver->isResetLabel('Karawang'))->toBeFalse();
});

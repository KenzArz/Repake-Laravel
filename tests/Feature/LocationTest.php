<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('guest cannot save a detected location', function () {
    $this->postJson(route('location.store'), ['kota' => 'Karawang'])
        ->assertUnauthorized();

    expect(User::where('kota', 'Karawang')->count())->toBe(0);
});

test('a logged-in user saves the detected city', function () {
    $user = User::factory()->create(['kota' => null]);

    $this->actingAs($user)
        ->postJson(route('location.store'), ['kota' => 'Karawang'])
        ->assertOk()
        ->assertJsonPath('kota', 'Karawang');

    expect($user->refresh()->kota)->toBe('Karawang');
});

test('location needs a city name', function () {
    $this->actingAs(User::factory()->create())
        ->post(route('location.store'), [])
        ->assertSessionHasErrors(['kota']);
});

test('location rejects an overly long city name', function () {
    $this->actingAs(User::factory()->create())
        ->post(route('location.store'), ['kota' => str_repeat('a', 101)])
        ->assertSessionHasErrors(['kota']);
});

test('profile location endpoint stores a complete user_location session', function () {
    $user = User::factory()->create(['kota' => null]);

    $this->actingAs($user)
        ->patchJson(route('profile.location'), ['kota' => 'Tanah Abang'])
        ->assertOk()
        ->assertJsonPath('kota', 'Tanah Abang')
        ->assertSessionHas('user_location', fn (array $location): bool => $location['kota'] === 'Tanah Abang'
            && array_key_exists('lat', $location)
            && array_key_exists('lng', $location));

    expect($user->refresh()->kota)->toBe('Tanah Abang');
});

test('profile location endpoint stores coordinates when provided', function () {
    $this->actingAs(User::factory()->create(['kota' => null]))
        ->patchJson(route('profile.location'), [
            'kota' => 'Telukjambe',
            'lat' => -6.325,
            'lng' => 107.301,
        ])
        ->assertOk()
        ->assertSessionHas('user_location', fn (array $location): bool => $location['lat'] === -6.325
            && $location['lng'] === 107.301);
});

test('profile location endpoint rejects out of range coordinates', function () {
    $this->actingAs(User::factory()->create())
        ->patchJson(route('profile.location'), ['kota' => 'Karawang', 'lat' => 999, 'lng' => 999])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['lat', 'lng']);
});

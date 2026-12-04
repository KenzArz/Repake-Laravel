<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

uses(RefreshDatabase::class);

test('named rate limiters are registered', function (string $name) {
    expect(RateLimiter::limiter($name))->not->toBeNull();
})->with([
    'auth',
    'demo-login',
    'demo-reset',
    'public-browse',
    'search',
    'api',
    'chat',
    'location',
]);

test('chat limiter is keyed per authenticated user', function () {
    $first = User::factory()->create();
    $second = User::factory()->create();

    $callback = RateLimiter::limiter('chat');

    $limitFor = fn (User $user) => $callback(
        Request::create('/chat')->setUserResolver(fn () => $user)
    );

    expect($limitFor($first)->key)->not->toBe($limitFor($second)->key);
});

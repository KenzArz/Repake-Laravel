<?php

use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('basic security headers are sent on web responses', function () {
    $this->get(route('home'))
        ->assertOk()
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
        ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
        ->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=(self)');
});

test('hsts is not sent on plain http', function () {
    $this->get(route('home'))->assertHeaderMissing('Strict-Transport-Security');
});

test('hsts is not sent on secure requests outside production', function () {
    $this->get('https://localhost/')
        ->assertHeaderMissing('Strict-Transport-Security');
});

test('hsts is sent on secure production requests', function () {
    $this->app['env'] = 'production';

    $this->get('https://localhost/')
        ->assertHeader('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
});

test('forwarded proto is trusted when a proxy is configured', function () {
    $this->app['env'] = 'production';
    config(['trustedproxy.proxies' => '*']);

    $this->withHeaders(['X-Forwarded-Proto' => 'https'])
        ->get(route('home'))
        ->assertHeader('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
});

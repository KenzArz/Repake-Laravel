<?php

use App\Http\Exceptions\WebErrorRedirector;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Tests\TestCase;

uses(TestCase::class);

function redirectorRequest(string $uri = '/contoh', string $method = 'GET'): Request
{
    return Request::create($uri, $method);
}

test('whitelisted web errors redirect home with the matching toast', function (int $status, string $flash) {
    $response = (new WebErrorRedirector)->handle(
        redirectorRequest(),
        new HttpException($status),
    );

    expect($response)->not->toBeNull()
        ->and($response->getStatusCode())->toBe(302)
        ->and($response->headers->get('Location'))->toBe(route('home'))
        ->and(session($flash))->not->toBeNull()
        ->and($response->headers->get('X-Robots-Tag'))->toBe('noindex');
})->with([
    [400, 'error'],
    [401, 'info'],
    [403, 'error'],
    [404, 'error'],
    [405, 'warning'],
    [419, 'warning'],
    [429, 'warning'],
]);

test('domain and validation statuses are never redirected', function (int $status) {
    $response = (new WebErrorRedirector)->handle(
        redirectorRequest(),
        new HttpException($status),
    );

    expect($response)->toBeNull();
})->with([409, 413, 422]);

test('api and json requests are never redirected', function () {
    $redirector = new WebErrorRedirector;

    $jsonRequest = redirectorRequest('/produk/1');
    $jsonRequest->headers->set('Accept', 'application/json');

    expect($redirector->handle(redirectorRequest('/api/v1/produk'), new NotFoundHttpException))->toBeNull()
        ->and($redirector->handle($jsonRequest, new NotFoundHttpException))->toBeNull();
});

test('errors on the home route render the minimal page instead of redirecting', function () {
    $request = redirectorRequest('/');
    $route = (new Route(['GET'], '/', fn () => null))->name('home');
    $request->setRouteResolver(fn () => $route);

    $response = (new WebErrorRedirector)->handle($request, new NotFoundHttpException);

    expect($response)->not->toBeNull()
        ->and($response->getStatusCode())->toBe(404)
        ->and($response->getContent())->toContain('Halaman atau data yang Anda cari tidak ditemukan.');
});

test('throttle responses keep their retry-after header', function () {
    $response = (new WebErrorRedirector)->handle(
        redirectorRequest(),
        new HttpException(429, 'Too Many Requests', null, ['Retry-After' => '60']),
    );

    expect($response->headers->get('Retry-After'))->toBe('60');
});

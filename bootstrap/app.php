<?php

use App\Http\Exceptions\WebErrorRedirector;
use App\Http\Middleware\EnsureUserIsNotBanned;
use App\Http\Middleware\IsAdmin;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\TouchLastSeen;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\PostTooLargeException;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->redirectGuestsTo(function (Request $request): string {
            $request->session()->flash('info', 'Silakan masuk dengan akun Google UNSIKA untuk melanjutkan.');

            return route('home');
        });

        $middleware->alias([
            'admin' => IsAdmin::class,
            'banned' => EnsureUserIsNotBanned::class,
        ]);

        $middleware->web(append: [
            TouchLastSeen::class,
        ]);

        $middleware->append(SecurityHeaders::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // Unggahan melebihi batas PHP (upload_max_filesize/post_max_size) ditolak
        // sebelum validasi berjalan. Beri pesan yang jelas, bukan halaman 413.
        $exceptions->render(function (PostTooLargeException $exception, Request $request) {
            $limit = ini_get('upload_max_filesize') ?: '2M';
            $message = "Ukuran berkas melebihi batas server ({$limit}). Pilih gambar yang lebih kecil.";

            // Kaitkan error ke field unggahan yang benar (images, bukti, avatar,
            // image, icon_file) agar ditampilkan di dekat input terkait.
            $field = array_key_first($request->allFiles()) ?: 'file';

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => $message,
                    'errors' => [$field => [$message]],
                ], 413);
            }

            return back()->withInput()->withErrors([$field => $message])->with('error', $message);
        });

        // Error web (403/404/405/419/429) dialihkan ke beranda atau halaman
        // asal dengan toast. Request JSON/API tidak disentuh.
        $exceptions->render(function (HttpExceptionInterface $exception, Request $request) {
            return app(WebErrorRedirector::class)->handle($request, $exception);
        });

        // Error server di produksi juga dialihkan, kecuali saat debug, request
        // JSON/API, maintenance 503, atau error terjadi di beranda sendiri.
        $exceptions->respond(function (Response $response, Throwable $exception, Request $request) {
            $status = $response->getStatusCode();

            if ($status < 500 || $status === 503 || $request->is('api/*') || $request->expectsJson()) {
                return $response;
            }

            if (config('app.debug') || $request->routeIs('home') || $request->is('/')) {
                return $response;
            }

            try {
                return app(WebErrorRedirector::class)->redirectAfterServerError($request);
            } catch (Throwable) {
                return $response;
            }
        });
    })->create();

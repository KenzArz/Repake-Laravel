<?php

namespace App\Http\Exceptions;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

/**
 * Kebijakan tampilan error untuk request web.
 *
 * Error web yang umum (400/401/403/404/405/419/429) tidak memakai halaman
 * default Laravel: pengguna dialihkan ke beranda (GET) atau kembali ke halaman
 * asal (POST/PUT/PATCH/DELETE) dengan toast yang sudah tersedia di layout.
 *
 * Request API/JSON, halaman maintenance, dan error di beranda sendiri tidak
 * dialihkan agar kontrak JSON tetap utuh dan tidak terjadi redirect loop.
 */
final class WebErrorRedirector
{
    /**
     * Status yang aman dialihkan. Status domain seperti 409 (konflik offer),
     * 413 (upload terlalu besar), dan 422 (validasi) sengaja tidak termasuk.
     *
     * @var array<int, array{0: string, 1: string}>
     */
    private const MESSAGES = [
        400 => ['error', 'Permintaan tidak valid.'],
        401 => ['info', 'Silakan masuk terlebih dahulu.'],
        403 => ['error', 'Anda tidak memiliki akses ke halaman tersebut.'],
        404 => ['error', 'Halaman atau data yang Anda cari tidak ditemukan.'],
        405 => ['warning', 'Aksi tersebut tidak didukung di halaman ini.'],
        419 => ['warning', 'Sesi Anda sudah berakhir. Silakan coba lagi.'],
        429 => ['warning', 'Terlalu banyak permintaan. Tunggu sebentar, lalu coba lagi.'],
    ];

    public function handle(Request $request, HttpExceptionInterface $exception): ?Response
    {
        $status = $exception->getStatusCode();

        if (! array_key_exists($status, self::MESSAGES)) {
            return null;
        }

        if ($this->shouldBypass($request)) {
            return null;
        }

        [$type, $message] = self::MESSAGES[$status];

        // Error di beranda sendiri tidak boleh dialihkan ke beranda lagi.
        if ($this->isHomeRequest($request)) {
            return response()->view('errors.minimal', [
                'status' => $status,
                'title' => 'Terjadi Kesalahan',
                'message' => $message,
            ], $status);
        }

        $response = $this->redirect($request, $type, $message);

        if ($status === 429) {
            $retryAfter = $exception->getHeaders()['Retry-After'] ?? null;

            if ($retryAfter !== null) {
                $response->headers->set('Retry-After', (string) $retryAfter);
            }
        }

        return $response;
    }

    public function redirectAfterServerError(Request $request): RedirectResponse
    {
        return $this->redirect($request, 'error', 'Terjadi kesalahan pada server. Silakan coba lagi.');
    }

    /**
     * Request JSON/API harus tetap menerima status dan body aslinya. Halaman
     * maintenance juga tidak boleh dialihkan karena beranda ikut 503.
     */
    private function shouldBypass(Request $request): bool
    {
        return $request->is('api/*')
            || $request->expectsJson()
            || app()->isDownForMaintenance();
    }

    /**
     * Deteksi beranda lewat nama rute maupun path agar kegagalan sebelum
     * routing (mis. session/DB mati) tidak memicu redirect ke beranda lagi.
     */
    private function isHomeRequest(Request $request): bool
    {
        return $request->routeIs('home') || $request->is('/');
    }

    private function redirect(Request $request, string $type, string $message): RedirectResponse
    {
        // POST/PUT/PATCH/DELETE dikembalikan ke halaman asal agar konteks form
        // tidak hilang. Referer eksternal diabaikan demi mencegah open redirect.
        $response = ! $request->isMethodSafe() && $this->hasLocalReferer($request)
            ? redirect()->back(fallback: route('home'))
            : redirect()->route('home');

        return $response
            ->with($type, $message)
            ->withHeaders(['X-Robots-Tag' => 'noindex']);
    }

    private function hasLocalReferer(Request $request): bool
    {
        $referer = $request->headers->get('referer');

        if (! is_string($referer) || $referer === '') {
            return false;
        }

        $host = parse_url($referer, PHP_URL_HOST);

        return is_string($host) && $host === $request->getHost();
    }
}

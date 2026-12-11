<?php

namespace App\Http\Controllers\Api\V1\Concerns;

use App\Models\User;
use Illuminate\Http\Request;

/**
 * Resolusi viewer untuk endpoint API publik.
 *
 * Endpoint publik tidak memakai middleware `auth:sanctum`, sehingga
 * `$request->user()` (guard default `web`) tidak pernah melihat Bearer token.
 * Helper ini membaca guard `sanctum` secara eksplisit: token valid menghasilkan
 * user, tanpa token menghasilkan null tanpa memaksa login.
 */
trait ResolvesViewer
{
    protected function viewer(Request $request): ?User
    {
        $user = $request->user('sanctum');

        return $user instanceof User ? $user : null;
    }
}

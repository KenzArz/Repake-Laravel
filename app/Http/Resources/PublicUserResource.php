<?php

namespace App\Http\Resources;

use App\Models\User;
use App\Support\MediaUrl;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Data pengguna yang aman ditampilkan ke publik.
 *
 * Jangan menambahkan email, nomor telepon, role, atau status banned di sini.
 * Data sensitif hanya boleh keluar lewat endpoint profil milik sendiri (`/me`).
 *
 * @mixin User
 */
class PublicUserResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'username' => $this->username,
            'avatar_url' => $this->avatar_url ? MediaUrl::make($this->avatar_url) : null,
            'kota' => $this->kota,
            'bio' => $this->bio,
            'is_online' => $this->isOnline(),
            'last_seen_at' => $this->last_seen_at?->toIso8601String(),
        ];
    }
}

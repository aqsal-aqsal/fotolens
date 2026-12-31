<?php

namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;

class VaultSessionService
{
    public const COOKIE_NAME = 'fotolens_vault';

    private const COOKIE_TTL_MINUTES = 43200;

    /**
     * Resolve or issue an encrypted HttpOnly browser vault token and return its SHA-256 hash.
     */
    public function resolveOwnerHash(Request $request): string
    {
        $cached = $request->attributes->get('_fotolens_owner_hash');
        if (is_string($cached) && $cached !== '') {
            return $cached;
        }

        $token = $request->cookie(self::COOKIE_NAME);

        if (! is_string($token) || preg_match('/^[a-f0-9]{64}$/', $token) !== 1) {
            $token = bin2hex(random_bytes(32));
            $secure = $request->isSecure() || (bool) config('session.secure', false) || app()->isProduction();

            Cookie::queue(
                Cookie::make(
                    self::COOKIE_NAME,
                    $token,
                    self::COOKIE_TTL_MINUTES,
                    '/',
                    null,
                    $secure,
                    true,
                    false,
                    'lax',
                ),
            );
        }

        $ownerHash = self::hashToken($token);
        $request->attributes->set('_fotolens_owner_hash', $ownerHash);

        return $ownerHash;
    }

    public static function hashToken(string $rawToken): string
    {
        return hash('sha256', $rawToken);
    }
}

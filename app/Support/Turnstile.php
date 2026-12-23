<?php

namespace App\Support;

use Illuminate\Support\Facades\Http;
use Throwable;

/** Cloudflare Turnstile. Disabled (always passes) when no secret is configured. Never used on signing. */
class Turnstile
{
    public static function enabled(): bool
    {
        return (bool) config('simplesign.turnstile.secret') && (bool) config('simplesign.turnstile.site_key');
    }

    public static function siteKey(): ?string
    {
        return config('simplesign.turnstile.site_key');
    }

    public static function verify(?string $token, ?string $action = null): bool
    {
        if (! self::enabled()) {
            return true;
        }
        if (! $token || strlen($token) > 2048) {
            return false;
        }
        try {
            $res = Http::asForm()->timeout(10)->post('https://challenges.cloudflare.com/turnstile/v0/siteverify', [
                'secret' => config('simplesign.turnstile.secret'),
                'response' => $token,
                'remoteip' => request()->ip(),
            ]);

            $ok = (bool) ($res->json('success') ?? false);
            if ($ok && $action && $res->json('action') && $res->json('action') !== $action) {
                return false;
            }

            return $ok;
        } catch (Throwable $e) {
            // Cloudflare unreachable: do not lock real users out; the other limits still apply
            logger()->warning('Turnstile unreachable: '.$e->getMessage());

            return true;
        }
    }
}

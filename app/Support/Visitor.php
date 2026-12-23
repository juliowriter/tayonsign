<?php

namespace App\Support;

use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Str;

/**
 * The current visitor: a signed-in user, or an anonymous browser identified by
 * the long-lived `ss_guest` cookie (set by the EnsureGuestToken middleware).
 * A guest sender may also have a verified email (`ss_sender`, encrypted cookie) proven by an
 * emailed code or a magic "manage" link; envelopes sent from that email are theirs in this browser.
 */
class Visitor
{
    public const COOKIE = 'ss_guest';

    public const SENDER_COOKIE = 'ss_sender';

    protected static ?string $guestToken = null;

    protected static ?string $verifiedEmail = null;

    public static function userId(): ?int
    {
        return auth()->id();
    }

    public static function guestToken(): ?string
    {
        if (static::$guestToken) {
            return static::$guestToken;
        }
        $cookie = request()->cookie(static::COOKIE);

        return is_string($cookie) && Str::isUuid($cookie) ? $cookie : null;
    }

    public static function setGuestToken(string $token): void
    {
        static::$guestToken = $token;
    }

    /** Email this guest browser has proven to control (null for signed-in users: they use user_id). */
    public static function verifiedEmail(): ?string
    {
        if (static::$verifiedEmail) {
            return static::$verifiedEmail;
        }
        $raw = request()->cookie(static::SENDER_COOKIE);
        if (! is_string($raw) || ! str_contains($raw, '|')) {
            return null;
        }
        [$email, $until] = explode('|', $raw, 2);

        return ((int) $until > time() && filter_var($email, FILTER_VALIDATE_EMAIL)) ? mb_strtolower($email) : null;
    }

    public static function rememberVerifiedEmail(string $email): void
    {
        $email = mb_strtolower(trim($email));
        $days = (int) config('simplesign.links.sender_cookie_days', 30);
        static::$verifiedEmail = $email;
        Cookie::queue(static::SENDER_COOKIE, $email.'|'.(time() + $days * 86400), $days * 1440, null, null, null, true, false, 'lax');
    }

    public static function forgetVerifiedEmail(): void
    {
        static::$verifiedEmail = null;
        Cookie::queue(Cookie::forget(static::SENDER_COOKIE));
    }

    public static function reset(): void
    {
        static::$guestToken = null;
        static::$verifiedEmail = null;
    }
}

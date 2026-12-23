<?php

namespace App\Services\Tayon;

/** Test double (TAYON_LAUNCH_FAKE=true): codes registered with `issue()` work once; anything else is not_found. */
class FakeTayonLaunch implements TayonLaunch
{
    /** @var array<string, array|string> code => payload, or an exception kind */
    public static array $codes = [];

    public static array $calls = [];

    public static function issue(array $payload): string
    {
        $code = bin2hex(random_bytes(32));
        static::$codes[$code] = $payload + [
            'tayon_account_uid' => 'uid'.substr($code, 0, 12), 'email' => 'ana@example.com', 'first_name' => 'Ana', 'last_name' => 'Souza',
            'phone' => null, 'locale' => 'pt_BR', 'country' => 'BR', 'is_team_member' => false,
            'integration_key' => str_repeat('k', 40), 'integration_key_name' => 'Doc Sign (automatic connection)',
        ];

        return $code;
    }

    public static function failWith(string $kind): string
    {
        $code = bin2hex(random_bytes(32));
        static::$codes[$code] = $kind;

        return $code;
    }

    public static function reset(): void
    {
        static::$codes = [];
        static::$calls = [];
    }

    public function exchange(string $code): array
    {
        static::$calls[] = $code;
        $hit = static::$codes[$code] ?? 'not_found';
        unset(static::$codes[$code]);
        if (is_string($hit)) {
            throw new TayonLaunchException($hit);
        }

        return $hit;
    }
}

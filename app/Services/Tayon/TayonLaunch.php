<?php

namespace App\Services\Tayon;

/**
 * The server-to-server half of the Tayon launch (Apps → Doc Sign): trades the one-time `code` from
 * `/tayon/connect?code=` for the user's profile and automatic Integration Key.
 */
interface TayonLaunch
{
    /**
     * @return array{tayon_account_uid: string, email: string, first_name: string, last_name: string, phone: ?string,
     *               locale: string, country: ?string, is_team_member: bool, integration_key: ?string, integration_key_name: ?string}
     *
     * @throws TayonLaunchException kind unauthorized | not_found | rate_limited | unavailable
     */
    public function exchange(string $code): array;
}

<?php

namespace App\Support;

use App\Models\Envelope;
use App\Models\User;

/** Moves what an anonymous browser (or a verified guest email) created into the account it signs into. */
class GuestClaim
{
    public static function claim(User $user, ?string $guestToken, ?string $verifiedEmail = null): int
    {
        $n = 0;
        if ($guestToken) {
            $n += Envelope::whereNull('user_id')->where('guest_token', $guestToken)
                ->update(['user_id' => $user->id, 'guest_token' => null]);
        }
        // envelopes sent from an email this browser proved it controls, when it is the account's email
        if ($verifiedEmail && mb_strtolower($verifiedEmail) === mb_strtolower($user->email)) {
            $n += Envelope::whereNull('user_id')->where('sender_email', mb_strtolower($user->email))->whereNotNull('sender_verified_at')
                ->update(['user_id' => $user->id, 'guest_token' => null]);
        }

        return $n;
    }
}

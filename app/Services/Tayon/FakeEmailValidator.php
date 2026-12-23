<?php

namespace App\Services\Tayon;

/** Dev/test stand-in with the same verdict shapes as the real validator. */
class FakeEmailValidator implements EmailValidator
{
    protected const TYPOS = ['gamil.com' => 'gmail.com', 'gmial.com' => 'gmail.com', 'gmail.con' => 'gmail.com', 'hotmial.com' => 'hotmail.com', 'yaho.com' => 'yahoo.com', 'outlok.com' => 'outlook.com'];

    protected const DISPOSABLE = ['mailinator.com', 'guerrillamail.com', '10minutemail.com', 'tempmail.com', 'yopmail.com', 'trashmail.com'];

    public function check(string $email): array
    {
        $email = mb_strtolower(trim($email));
        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['result' => 'bad', 'reason' => 'invalid syntax', 'suggestion' => null, 'fail_open' => false];
        }
        [$user, $domain] = explode('@', $email, 2);
        if (isset(self::TYPOS[$domain])) {
            return ['result' => 'bad', 'reason' => 'typo domain', 'suggestion' => $user.'@'.self::TYPOS[$domain], 'fail_open' => false];
        }
        foreach (self::DISPOSABLE as $d) {
            if ($domain === $d || str_ends_with($domain, '.'.$d)) {
                return ['result' => 'bad', 'reason' => 'disposable email', 'suggestion' => null, 'fail_open' => false];
            }
        }
        if (str_ends_with($domain, '.invalid') || $user === 'bounce') {
            return ['result' => 'bad', 'reason' => 'invalid mx server', 'suggestion' => null, 'fail_open' => false];
        }

        return ['result' => 'valid', 'reason' => null, 'suggestion' => null, 'fail_open' => false];
    }
}

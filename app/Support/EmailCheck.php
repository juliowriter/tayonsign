<?php

namespace App\Support;

use App\Models\EmailCheck as EmailCheckRow;
use App\Services\Tayon\EmailValidator;
use Illuminate\Support\Facades\RateLimiter;

/**
 * Cached front door to Tayon's validator. Each distinct address costs one Tayon credit at most
 * about once a month (valid verdicts cached 30 days, bad ones 7 days, fail-open results 1 hour).
 */
class EmailCheck
{
    /** @return array{ok: bool, reason: ?string, suggestion: ?string, message: ?string} */
    public static function check(string $email): array
    {
        $email = mb_strtolower(trim($email));
        if (! filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 190) {
            return self::verdict('bad', 'invalid syntax', null);
        }
        $row = EmailCheckRow::where('email', $email)->first();
        if ($row && $row->checked_at->gt(now()->subHours($row->fail_open ? 1 : ($row->result === 'valid' ? 720 : 168)))) {
            return self::verdict($row->result, $row->reason, $row->suggestion);
        }
        // protect the credit budget from bots: 60 fresh lookups per minute per IP
        $key = 'emailcheck:'.(request()?->ip() ?? 'cli');
        if (RateLimiter::tooManyAttempts($key, 60)) {
            return self::verdict('valid', null, null);
        }
        RateLimiter::hit($key, 60);
        $v = app(EmailValidator::class)->check($email);
        EmailCheckRow::updateOrCreate(['email' => $email], [
            'result' => $v['result'], 'reason' => $v['reason'], 'suggestion' => $v['suggestion'],
            'fail_open' => $v['fail_open'], 'checked_at' => now(),
        ]);

        return self::verdict($v['result'], $v['reason'], $v['suggestion']);
    }

    protected static function verdict(string $result, ?string $reason, ?string $suggestion): array
    {
        if ($result !== 'bad') {
            return ['ok' => true, 'reason' => null, 'suggestion' => null, 'message' => null];
        }
        $message = match (true) {
            $reason === 'typo domain' => __('This email address looks mistyped.'),
            $reason === 'disposable email' => __('Temporary email addresses are not accepted. Please use a permanent address.'),
            default => __('This email address does not seem to exist. Please check it.'),
        };
        if ($suggestion) {
            $message .= ' '.__('Did you mean :s?', ['s' => $suggestion]);
        }

        return ['ok' => false, 'reason' => $reason, 'suggestion' => $suggestion, 'message' => $message];
    }
}

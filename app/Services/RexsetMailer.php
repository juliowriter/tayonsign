<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Transactional email through the Rexset API (POST send.rexset.com/send.php with an X-API-Key header).
 * One recipient per call, HTML only, no attachments (10 MB cap) — documents always travel as links.
 */
class RexsetMailer
{
    /** @return array{ok: bool, status: int, error: ?string, retry: bool} */
    public function deliver(string $to, string $subject, string $html, ?string $toName = null, ?string $replyTo = null, ?string $fromName = null): array
    {
        $cfg = config('services.rexset');
        if (empty($cfg['key'])) {
            Log::warning('Rexset key missing; email not sent', ['to' => $to, 'subject' => $subject]);

            return ['ok' => false, 'status' => 0, 'error' => 'REXSET_EMAIL_API_KEY missing', 'retry' => false];
        }
        $url = rtrim($cfg['url'], '/');
        if (! str_ends_with($url, '.php')) {
            $url .= '/send.php';
        }
        $body = array_filter([
            'from' => $cfg['from'],
            'from_name' => $fromName ?: $cfg['from_name'],
            'to' => $to,
            'to_name' => $toName,
            'reply_to' => $replyTo,
            'subject' => $subject,
            'body' => $html,
            'is_html' => true,
        ], fn ($v) => $v !== null && $v !== '');

        try {
            $res = Http::timeout(20)->withHeaders(['X-API-Key' => $cfg['key']])->acceptJson()->post($url, $body);
            if ($res->successful()) {
                return ['ok' => true, 'status' => $res->status(), 'error' => null, 'retry' => false];
            }
            $err = mb_substr($res->body(), 0, 400);
            Log::warning('Rexset send failed', ['status' => $res->status(), 'body' => $err]);

            // 429 (mailbox limit) and 5xx are worth retrying; 4xx validation errors are not
            return ['ok' => false, 'status' => $res->status(), 'error' => $err, 'retry' => $res->status() === 429 || $res->status() >= 500];
        } catch (Throwable $e) {
            Log::warning('Rexset send error: '.$e->getMessage());

            return ['ok' => false, 'status' => 0, 'error' => mb_substr($e->getMessage(), 0, 400), 'retry' => true];
        }
    }

    /** Backwards-compatible boolean form (password reset). */
}

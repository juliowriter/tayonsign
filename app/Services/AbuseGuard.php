<?php

namespace App\Services;

use App\Models\Envelope;
use App\Models\Recipient;
use App\Models\SenderFlag;

/**
 * Automatic checks before an envelope is emailed. No document quotas: only bursts of new
 * recipients, phishing-shaped messages and mass-mailing of one file are held for a human review.
 */
class AbuseGuard
{
    /** null = fine, otherwise the reason it is held for review. */
    public function reviewReason(Envelope $e): ?string
    {
        $sender = mb_strtolower((string) $e->ownerEmail());
        if (SenderFlag::isTrusted($sender)) {
            return null;
        }
        $tier = $e->tayon_connection_id ? 'tayon' : ($e->user_id ? 'user' : 'guest');
        $limits = config("simplesign.velocity.$tier");
        $new = $e->recipients->pluck('email')->map(fn ($m) => mb_strtolower($m))->unique();

        foreach (['hour' => now()->subHour(), 'day' => now()->subDay()] as $window => $since) {
            $past = Recipient::query()
                ->join('envelopes', 'envelopes.id', '=', 'recipients.envelope_id')
                ->where('envelopes.id', '!=', $e->id)
                ->whereNotNull('envelopes.sent_at')
                ->where('envelopes.sent_at', '>=', $since)
                ->where(fn ($q) => $e->user_id ? $q->where('envelopes.user_id', $e->user_id) : $q->where('envelopes.sender_email', $sender))
                ->distinct()->pluck('recipients.email')->map(fn ($m) => mb_strtolower($m));
            if ($past->merge($new)->unique()->count() > $limits[$window]) {
                return "velocity: more than {$limits[$window]} distinct recipients per $window ($tier)";
            }
        }

        $hashes = $e->documents->pluck('sha256')->all();
        if ($hashes) {
            $sameDoc = Recipient::query()
                ->join('documents', 'documents.envelope_id', '=', 'recipients.envelope_id')
                ->join('envelopes', 'envelopes.id', '=', 'recipients.envelope_id')
                ->whereIn('documents.sha256', $hashes)
                ->where('envelopes.id', '!=', $e->id)
                ->where('envelopes.sent_at', '>=', now()->subDay())
                ->distinct()->count('recipients.email');
            if ($sameDoc + $new->count() > (int) config('simplesign.velocity.same_document_day')) {
                return 'same document mass-sent to many recipients in 24h';
            }
        }

        $text = $e->title."\n".$e->message;
        preg_match_all('#\bhttps?://[^\s<>"\']+|\bwww\.[^\s<>"\']+#i', $text, $m);
        $links = $m[0] ?? [];
        if (count($links) > (int) config('simplesign.velocity.max_links')) {
            return 'too many links in the message';
        }
        foreach ($links as $link) {
            $host = mb_strtolower((string) parse_url(str_starts_with($link, 'http') ? $link : 'http://'.$link, PHP_URL_HOST));
            if (in_array(preg_replace('/^www\./', '', $host), config('simplesign.velocity.blocked_link_hosts'), true)) {
                return 'link shortener in the message ('.$host.')';
            }
            if (filter_var($host, FILTER_VALIDATE_IP)) {
                return 'raw IP address link in the message';
            }
        }
        if (preg_match('/\b(password|passcode|bank account|routing number|wire transfer|gift card|crypto|bitcoin|verify your account|account suspended|social security)\b/i', $text)) {
            return 'phishing-like wording in the message';
        }

        return null;
    }
}

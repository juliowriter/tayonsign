<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmailLog extends Model
{
    protected $table = 'email_log';

    protected $guarded = ['id'];

    protected $hidden = ['html'];

    /** Emails whose body is a one-time code: the whole body is dropped once delivered. */
    public const CODE_TYPES = ['sender_code', 'recipient_code', 'email_change_code'];

    protected function casts(): array
    {
        // encrypted at rest (APP_KEY): a queued or failed email still holds its live links until it is delivered
        return ['sent_at' => 'datetime', 'html' => 'encrypted'];
    }

    public function envelope(): BelongsTo
    {
        return $this->belongsTo(Envelope::class);
    }

    /**
     * The copy kept after delivery: every link that grants access (signing links, password resets, signed URLs)
     * and every one-time code is removed, so the log never holds a working credential.
     */
    public static function redact(string $html, string $type): string
    {
        if (in_array($type, self::CODE_TYPES, true)) {
            return '<p>[one-time code removed after delivery]</p>';
        }

        return preg_replace_callback('#https?://[^\s"\'<>]+#i', function ($m) {
            $url = html_entity_decode($m[0]);

            return preg_match('#/s/[A-Za-z0-9]+|/reset-password/|[?&]signature=#', $url) ? '#link-removed-after-delivery' : $m[0];
        }, $html);
    }
}

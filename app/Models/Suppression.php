<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Suppression extends Model
{
    public const UPDATED_AT = null;

    protected $guarded = ['id'];

    public static function blocks(string $recipient, ?string $sender): bool
    {
        $recipient = mb_strtolower($recipient);

        return static::where('recipient_email', $recipient)
            ->where(fn ($q) => $q->whereNull('sender_email')->when($sender, fn ($q) => $q->orWhere('sender_email', mb_strtolower($sender))))
            ->exists();
    }
}

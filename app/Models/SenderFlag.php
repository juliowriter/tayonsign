<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SenderFlag extends Model
{
    protected $guarded = ['id'];

    public static function isBlocked(?string $email): bool
    {
        return $email && static::where('email', mb_strtolower($email))->where('status', 'blocked')->exists();
    }

    public static function isTrusted(?string $email): bool
    {
        return $email && static::where('email', mb_strtolower($email))->where('status', 'trusted')->exists();
    }
}

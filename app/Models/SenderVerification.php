<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SenderVerification extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['expires_at' => 'datetime', 'verified_at' => 'datetime'];
    }
}

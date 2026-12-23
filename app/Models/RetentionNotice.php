<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RetentionNotice extends Model
{
    public $timestamps = false;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['notified_at' => 'datetime', 'purge_at' => 'datetime', 'done_at' => 'datetime'];
    }
}

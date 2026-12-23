<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EmailCheck extends Model
{
    public $timestamps = false;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['checked_at' => 'datetime', 'fail_open' => 'boolean'];
    }
}

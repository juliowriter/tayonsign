<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class Template extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['roles' => 'array', 'documents' => 'array', 'fields' => 'array'];
    }

    protected static function booted(): void
    {
        static::creating(fn (Template $t) => $t->uuid ??= (string) Str::uuid());
    }

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

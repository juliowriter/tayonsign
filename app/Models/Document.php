<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Document extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['page_sizes' => 'array'];
    }

    protected static function booted(): void
    {
        static::creating(fn (Document $d) => $d->uuid ??= (string) Str::uuid());
    }

    public function envelope(): BelongsTo
    {
        return $this->belongsTo(Envelope::class);
    }

    public function fields(): HasMany
    {
        return $this->hasMany(Field::class);
    }
}

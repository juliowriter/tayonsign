<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use LogicException;

class AuditCheckpoint extends Model
{
    public const UPDATED_AT = null;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['day' => 'date'];
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Audit checkpoints are append-only.'));
        static::deleting(fn () => throw new LogicException('Audit checkpoints are append-only.'));
    }
}

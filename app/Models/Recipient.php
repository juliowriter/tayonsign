<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Recipient extends Model
{
    /** Per-recipient colors used in the field editor (index = color). */
    public const COLORS = ['#6366f1', '#10b981', '#f59e0b', '#ef4444', '#06b6d4', '#a855f7', '#84cc16', '#ec4899'];

    protected $guarded = ['id'];

    protected $hidden = ['token_hash'];

    protected function casts(): array
    {
        return [
            'sent_at' => 'datetime',
            'viewed_at' => 'datetime',
            'otp_verified_at' => 'datetime',
            'consented_at' => 'datetime',
            'signed_at' => 'datetime',
            'declined_at' => 'datetime',
            'last_reminded_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(fn (Recipient $r) => $r->uuid ??= (string) Str::uuid());
    }

    public function envelope(): BelongsTo
    {
        return $this->belongsTo(Envelope::class);
    }

    public function fields(): HasMany
    {
        return $this->hasMany(Field::class);
    }

    public function signatures(): HasMany
    {
        return $this->hasMany(Signature::class);
    }

    public function isSigner(): bool
    {
        return $this->role === 'signer';
    }

    public function hasSigned(): bool
    {
        return $this->status === 'signed';
    }

    public function colorHex(): string
    {
        return self::COLORS[$this->color % count(self::COLORS)];
    }

    /** Issue a fresh signing link token (only its hash is stored). Returns the raw token. */
    public function issueToken(): string
    {
        $raw = Str::random(48);
        $this->forceFill(['token_hash' => hash('sha256', $raw)])->save();

        return $raw;
    }

    public static function findByToken(string $raw): ?self
    {
        return strlen($raw) >= 32 ? static::where('token_hash', hash('sha256', $raw))->first() : null;
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            'pending' => __('Waiting'),
            'sent' => __('Invited'),
            'viewed' => __('Viewed'),
            'signed' => __('Signed'),
            'declined' => __('Declined'),
            'cc' => __('Gets a copy'),
            default => $this->status,
        };
    }
}

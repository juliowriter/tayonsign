<?php

namespace App\Models;

use App\Models\Concerns\OwnedByVisitor;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Envelope extends Model
{
    use OwnedByVisitor;

    public const DRAFT = 'draft';
    public const SENT = 'sent';
    public const COMPLETED = 'completed';
    public const DECLINED = 'declined';
    public const VOIDED = 'voided';
    public const EXPIRED = 'expired';
    public const HELD = 'held';

    /** Closed envelopes that never completed (retention: closed_days). */
    public const CLOSED = [self::DECLINED, self::VOIDED, self::EXPIRED];

    protected bool $senderEmailOwnership = true;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'sender_verified_at' => 'datetime',
            'expires_at' => 'datetime',
            'sent_at' => 'datetime',
            'completed_at' => 'datetime',
            'voided_at' => 'datetime',
            'last_activity_at' => 'datetime',
            'closed_at' => 'datetime',
            'delete_requested_at' => 'datetime',
            'purge_after' => 'datetime',
            'purged_at' => 'datetime',
            'seal_info' => 'array',
            'tayon_push_info' => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Envelope $e) {
            $e->uuid ??= (string) Str::uuid();
            $e->last_activity_at ??= now();
        });
    }

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(Document::class)->orderBy('position')->orderBy('id');
    }

    public function recipients(): HasMany
    {
        return $this->hasMany(Recipient::class)->orderBy('routing_order')->orderBy('id');
    }

    public function signers(): HasMany
    {
        return $this->recipients()->where('role', 'signer');
    }

    public function fields(): HasMany
    {
        return $this->hasMany(Field::class);
    }

    public function signatures(): HasMany
    {
        return $this->hasMany(Signature::class);
    }

    public function events(): HasMany
    {
        return $this->hasMany(AuditEvent::class)->orderBy('seq');
    }

    public function tayonConnection(): BelongsTo
    {
        return $this->belongsTo(TayonConnection::class);
    }

    public function isDraft(): bool
    {
        return $this->status === self::DRAFT;
    }

    public function isOpen(): bool
    {
        return $this->status === self::SENT;
    }

    public function isCompleted(): bool
    {
        return $this->status === self::COMPLETED;
    }

    public function isPurged(): bool
    {
        return $this->purged_at !== null;
    }

    public function verifyUrl(): ?string
    {
        return $this->verification_id ? url('/verify/'.$this->verification_id) : null;
    }

    /** Lowest routing order that still has a signer who has not signed. */
    public function currentRoutingOrder(): ?int
    {
        $pending = $this->signers->whereNotIn('status', ['signed']);

        return $pending->isEmpty() ? null : (int) $pending->min('routing_order');
    }

    public function senderLabel(): string
    {
        return $this->sender_name ?: ($this->user?->name ?: (string) $this->sender_email);
    }

    public function ownerEmail(): ?string
    {
        return $this->user?->email ?: $this->sender_email;
    }

    public function touchActivity(): void
    {
        $this->forceFill(['last_activity_at' => now()])->saveQuietly();
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            self::DRAFT => __('Draft'),
            self::SENT => __('Out for signature'),
            self::COMPLETED => __('Completed'),
            self::DECLINED => __('Declined'),
            self::VOIDED => __('Voided'),
            self::EXPIRED => __('Expired'),
            self::HELD => __('Under review'),
            default => $this->status,
        };
    }

    public function statusClass(): string
    {
        return match ($this->status) {
            self::COMPLETED => 'success',
            self::SENT => 'primary',
            self::DRAFT => 'secondary',
            self::HELD => 'warning',
            default => 'danger',
        };
    }
}

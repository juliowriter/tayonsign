<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class Field extends Model
{
    public const TYPES = ['signature', 'initials', 'date', 'text', 'checkbox', 'name', 'email', 'company', 'dropdown', 'radio'];

    /** Filled automatically from the recipient's details or the signing date. */
    public const AUTO = ['name', 'email', 'company', 'date'];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'required' => 'boolean',
            'options' => 'array',
            'filled_at' => 'datetime',
            'x' => 'float', 'y' => 'float', 'w' => 'float', 'h' => 'float',
        ];
    }

    protected static function booted(): void
    {
        static::creating(fn (Field $f) => $f->uuid ??= (string) Str::uuid());
    }

    public function recipient(): BelongsTo
    {
        return $this->belongsTo(Recipient::class);
    }

    public function document(): BelongsTo
    {
        return $this->belongsTo(Document::class);
    }

    public static function typeLabel(string $type): string
    {
        return match ($type) {
            'signature' => __('Signature'),
            'initials' => __('Initials'),
            'date' => __('Date signed'),
            'text' => __('Text'),
            'checkbox' => __('Checkbox'),
            'name' => __('Full name'),
            'email' => __('Email'),
            'company' => __('Company'),
            'dropdown' => __('Dropdown'),
            'radio' => __('Choice'),
            default => $type,
        };
    }

    public static function typeIcon(string $type): string
    {
        return match ($type) {
            'signature' => 'mdi-draw',
            'initials' => 'mdi-signature-text',
            'date' => 'mdi-calendar',
            'text' => 'mdi-format-text',
            'checkbox' => 'mdi-checkbox-marked-outline',
            'name' => 'mdi-account',
            'email' => 'mdi-email-outline',
            'company' => 'mdi-domain',
            'dropdown' => 'mdi-menu-down',
            'radio' => 'mdi-radiobox-marked',
            default => 'mdi-help',
        };
    }
}

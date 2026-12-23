<?php

namespace App\Models;

use App\Support\Promo;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class PromoSlot extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['html' => 'array', 'images' => 'array', 'alt' => 'array'];
    }

    protected static function booted(): void
    {
        static::saved(fn (self $s) => Cache::forget("promo:{$s->key}"));
        static::deleted(fn (self $s) => Cache::forget("promo:{$s->key}"));
    }

    /** Cached slot (no query per page view); null if the slot does not exist. */
    public static function forKey(string $key): ?self
    {
        $attrs = Cache::rememberForever("promo:$key", fn () => static::where('key', $key)->first()?->getAttributes() ?? false);

        return $attrs ? (new static)->newFromBuilder($attrs) : null;
    }

    protected function localized(?array $map): string
    {
        $map ??= [];
        $v = trim((string) ($map[app()->getLocale()] ?? ''));

        return $v !== '' ? $v : trim((string) ($map['en'] ?? ''));
    }

    public function localizedHtml(): string
    {
        return $this->localized($this->html);
    }

    public function localizedAlt(): string
    {
        return $this->localized($this->alt);
    }

    /** Uploaded images in breakpoint order: [bp => [file, w, h, media]]. */
    public function sources(): array
    {
        $out = [];
        foreach (Promo::SLOTS[$this->key]['breakpoints'] ?? [] as $bp => $def) {
            if (! empty($this->images[$bp]['file'])) {
                $out[$bp] = $this->images[$bp] + ['media' => $def['media']];
            }
        }

        return $out;
    }

    public function isVisible(): bool
    {
        return match ($this->mode) {
            'html' => $this->localizedHtml() !== '',
            'image' => $this->sources() !== [],
            default => false,
        };
    }
}

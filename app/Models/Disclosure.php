<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Versioned ESIGN consumer disclosure. The text lives in resources/disclosures/{locale}.md;
 * current() publishes a new version whenever the file's content changes, so every consent
 * points at the exact text the signer saw.
 */
class Disclosure extends Model
{
    public $timestamps = false;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['published_at' => 'datetime'];
    }

    public static function current(?string $locale = null): self
    {
        $locale ??= app()->getLocale();
        $file = resource_path("disclosures/$locale.md");
        if (! is_file($file)) {
            $locale = 'en';
            $file = resource_path('disclosures/en.md');
        }
        $body = (string) file_get_contents($file);
        $hash = hash('sha256', $body);
        $latest = static::where('locale', $locale)->orderByDesc('version')->first();
        if ($latest && $latest->sha256 === $hash) {
            return $latest;
        }
        $title = trim(ltrim(strtok($body, "\n"), '# ')) ?: 'Electronic Records and Signature Disclosure';

        return static::create([
            'locale' => $locale,
            'version' => ($latest?->version ?? 0) + 1,
            'title' => $title,
            'body' => $body,
            'sha256' => $hash,
            'published_at' => now(),
        ]);
    }

    public function html(): string
    {
        $html = \Illuminate\Support\Str::markdown($this->body, ['html_input' => 'strip', 'allow_unsafe_links' => false]);

        // the page already has its own <h1>
        return preg_replace('#<(/?)h1>#', '<$1h2>', $html);
    }
}

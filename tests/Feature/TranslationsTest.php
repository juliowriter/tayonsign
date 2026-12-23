<?php

namespace Tests\Feature;

use Tests\TestCase;

/** Every literal __('…') string in the app has a translation in each JSON locale file. */
class TranslationsTest extends TestCase
{
    public static function keys(): array
    {
        $files = array_merge(
            glob(base_path('app/{,*/,*/*/,*/*/*/}*.php'), GLOB_BRACE),
            glob(base_path('resources/views/{,*/,*/*/,*/*/*/}*.blade.php'), GLOB_BRACE),
            [base_path('routes/web.php')],
        );
        $keys = [];
        foreach ($files as $f) {
            $src = (string) file_get_contents($f);
            // __('text') and __("text") with a plain literal first argument
            preg_match_all("/__\\(\\s*'((?:[^'\\\\]|\\\\.)*)'\\s*[,)]/s", $src, $m1);
            preg_match_all('/__\\(\\s*"((?:[^"\\\\$]|\\\\.)*)"\\s*[,)]/s', $src, $m2);
            foreach ($m1[1] as $k) {
                $keys[] = stripcslashes(str_replace(["\\'"], ["'"], $k));
            }
            foreach ($m2[1] as $k) {
                $keys[] = stripcslashes($k);
            }
        }

        // translation groups (marketing.*, validation.*) live in PHP files, checked elsewhere
        return array_values(array_unique(array_filter($keys, fn ($k) => ! preg_match('/^[a-z_]+\\.[a-z_.]+$/', $k))));
    }

    public function test_every_string_is_translated(): void
    {
        $keys = self::keys();
        $this->assertGreaterThan(300, count($keys));
        foreach (['pt_BR', 'es'] as $locale) {
            $json = json_decode((string) file_get_contents(lang_path($locale.'.json')), true);
            $this->assertIsArray($json, "$locale.json is valid JSON");
            $missing = array_values(array_filter($keys, fn ($k) => ! array_key_exists($k, $json)));
            $this->assertSame([], $missing, "missing in $locale.json");
        }
    }
}

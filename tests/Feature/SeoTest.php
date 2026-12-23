<?php

namespace Tests\Feature;

use App\Support\Seo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeoTest extends TestCase
{
    use RefreshDatabase;

    public static function pages(): array
    {
        $out = [];
        foreach (Seo::PAGES as $page => $paths) {
            foreach ($paths as $locale => $path) {
                $out["$page.$locale"] = [$page, $locale, '/'.$path];
            }
        }

        return $out;
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('pages')]
    public function test_marketing_page_is_indexable_and_localized(string $page, string $locale, string $path): void
    {
        $res = $this->get($path)->assertOk();
        $html = $res->getContent();

        $this->assertFalse($res->headers->has('X-Robots-Tag'));
        $this->assertStringContainsString('<html lang="'.str_replace('_', '-', $locale).'"', $html);
        $this->assertStringContainsString('<meta name="robots" content="index, follow', $html);
        $this->assertStringContainsString('<link rel="canonical" href="'.url($path).'">', $html);
        foreach (['en', 'pt-BR', 'es', 'x-default'] as $tag) {
            $this->assertStringContainsString('hreflang="'.$tag.'"', $html);
        }
        $this->assertStringContainsString('<title>'.e(trans("marketing.meta.$page.title", [], $locale)).'</title>', $html);
        $this->assertLessThanOrEqual(160, mb_strlen(trans("marketing.meta.$page.description", [], $locale)));

        preg_match('#<script type="application/ld\+json">(.*?)</script>#s', $html, $m);
        $ld = json_decode($m[1] ?? '', true);
        $this->assertIsArray($ld, 'JSON-LD must parse');
        $types = array_column($ld['@graph'], '@type');
        $this->assertContains('WebApplication', $types);
        if (Seo::faq($page)) {
            $this->assertContains('FAQPage', $types);
        }

        // one H1 per page
        $this->assertSame(1, substr_count($html, '<h1'));
    }

    public function test_marketing_url_sets_session_locale(): void
    {
        $this->get('/pt-br')->assertOk()->assertSee(trans('marketing.home.h1', [], 'pt_BR'));
        $this->assertSame('pt_BR', session('locale'));
        $this->get('/es/como-funciona')->assertOk()->assertSee(trans('marketing.pages.how.h1', [], 'es'));
        $this->assertSame('es', session('locale'));
    }

    public function test_private_pages_are_noindex(): void
    {
        $this->get('/documents')->assertHeader('X-Robots-Tag', 'noindex, nofollow');
        $this->get('/verify/ABCDEFGHJK')->assertHeader('X-Robots-Tag', 'noindex, nofollow');
        $this->get('/login')->assertHeader('X-Robots-Tag', 'noindex, follow');
    }

    public function test_nothing_is_indexable_when_disabled(): void
    {
        config(['app.indexable' => false]);
        $this->get('/')->assertHeader('X-Robots-Tag', 'noindex, nofollow')->assertSee('content="noindex, nofollow"', false);
    }

    public function test_sitemap_lists_every_page_and_locale(): void
    {
        $res = $this->get('/sitemap.xml')->assertOk()->assertHeader('Content-Type', 'application/xml; charset=utf-8');
        $xml = simplexml_load_string($res->getContent());
        $this->assertNotFalse($xml);
        $this->assertCount(count(Seo::PAGES) * 3, $xml->url);
        $this->assertStringContainsString('hreflang="pt-BR"', $res->getContent());
    }

    public function test_llms_files(): void
    {
        $this->get('/llms.txt')->assertOk()->assertSee('# TayonSign by Tayon', false)->assertSee(url('/pt-br'), false);
        $this->get('/llms-full.txt')->assertOk()->assertSee('## How TayonSign works', false)->assertSee('ESIGN', false);
    }

    public function test_locale_switch_from_marketing_page_goes_to_alternate(): void
    {
        $this->from(url('/how-it-works'))->get('/locale/es')->assertRedirect(url('/es/como-funciona'));
    }

    public function test_marketing_copy_has_the_same_shape_in_every_locale(): void
    {
        $shape = function ($v) use (&$shape) {
            return is_array($v) ? array_map($shape, $v) : 'x';
        };
        $en = $shape(require lang_path('en/marketing.php'));
        foreach (['pt_BR', 'es'] as $l) {
            $this->assertSame($en, $shape(require lang_path("$l/marketing.php")), "$l/marketing.php differs from en");
        }
    }
}

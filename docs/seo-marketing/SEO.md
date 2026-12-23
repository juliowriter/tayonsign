# SEO and AI discoverability

How TayonSign is presented to search engines and AI assistants: head tags (canonical, hreflang, Open Graph, JSON-LD), the robots policy for public vs private pages, the crawl files (robots.txt, sitemap, llms.txt), multi-host canonical rules, and what to change on your own domain. Read when changing anything in `<head>`, robots, or the public pages' discoverability.

---

## Head tags (`resources/views/layouts/partials/head.blade.php`)

| Tag | Source |
|---|---|
| `<title>`, description | `Seo::meta($page)` → `marketing.meta.<page>.{title,description}` in the current locale; non-marketing pages use their Livewire title |
| `<meta name="robots">` | `Seo::robots()` |
| canonical | `Seo::canonical($page)` on marketing pages (always `APP_URL`), `url()->current()` elsewhere |
| hreflang | `Seo::alternates($page)`: `en`, `pt-BR`, `es` and `x-default` (English), all on `APP_URL` |
| Open Graph / Twitter | `og:type website`, site name, title, description, `og:url` = canonical, `og:image` = `Seo::ogImage()` (`public/images/og-{en,pt-br,es}.png`, 1200×630), `og:locale` + alternates (`en_US`, `pt_BR`, `es_ES`), `summary_large_image` |
| JSON-LD | `Seo::jsonLd($page)`: `Organization` (Tayon), `WebApplication` (free `Offer` price 0 USD, `featureList` from `marketing.features_list`, alternate names), `WebPage`; plus `FAQPage` when the page has a FAQ, `BreadcrumbList` on every page but home, `HowTo` on home and use cases |

## Multiple hosts, one canonical

- The app can answer on several hosts, for example an old domain next to the current one. `APP_URL` is the canonical one.
- `Seo::canonical()` builds every canonical, hreflang, sitemap `<loc>`, JSON-LD `@id`/`url` and llms.txt link from `config('app.url')`, whatever host served the request. Search engines therefore consolidate duplicates onto `APP_URL`.
- `Seo::url()` (navigation, footer, language links) uses `url()`, so a visitor stays on the host they used.
- Optional: `SS_LEGACY_HOSTS=old.example.com` makes `LegacyHostRedirect` 301 page views to `APP_URL` (signed URLs, `livewire/*` and `/up` still served in place). It is off by default.
- Covered by `tests/Feature/LegacyHostTest.php` (other hosts: 200, canonical/hreflang and sitemap on `APP_URL`, nav links on the visitor's host; redirect only for configured hosts, never for signed URLs).

## Robots policy

| Response | Robots value |
|---|---|
| Any page when `config('app.indexable')` is false (`APP_INDEXABLE`, default true only in `APP_ENV=production`) | `noindex, nofollow` |
| Marketing pages (`Seo::page()` set) | `index, follow, max-image-preview:large, max-snippet:-1` |
| `login`, `register`, `password.request` | `noindex, follow` |
| Everything else (documents, editor, `/verify/{ID}` results, signing, admin, account…) | `noindex, nofollow` |

- The same value goes in the `<meta name="robots">` tag and, for every non-indexable response that has no `X-Robots-Tag` yet, in the `X-Robots-Tag` header (`App\Http\Middleware\SeoHeaders`; it skips `sitemap.xml`, `robots.txt`, `llms.txt`, `llms-full.txt`).
- Dev: `APP_ENV=local` → noindex everywhere.

## Crawl files

| File | Source | Content |
|---|---|---|
| `/robots.txt` | static `public/robots.txt` | `Allow: /`, Disallow for `/e/ /s/ /d/ /documents /templates /verify/ /report/ /unsubscribe/ /sender/ /account /admin /livewire/ /locale/`; the same block repeated for named AI crawlers (GPTBot, OAI-SearchBot, ChatGPT-User, ClaudeBot, Claude-SearchBot, Claude-User, PerplexityBot, Perplexity-User, Google-Extended, Applebot(-Extended), Bingbot, meta-externalagent, xAI-Bot, CCBot); `Sitemap: https://sign.tayon.app/sitemap.xml` |
| `/sitemap.xml` | `MarketingController::sitemap` + `marketing/sitemap.blade.php` | every page × locale (`Seo::sitemap()`), `xhtml:link` alternates, `lastmod` = newest mtime of `lang/*/marketing.php`, `changefreq monthly`, priority 1.0 home / 0.8 others |
| `/llms.txt` | `MarketingController::llms` + `marketing/llms.blade.php` (`full=false`) | English summary, price, maker, languages, feature list, every page with description, page lists in PT-BR and ES |
| `/llms-full.txt` | same view, `full=true` | adds the full text of every article (`Seo::ARTICLES`), the verify intro and the FAQ |

All of them are generated from the same translation files as the pages, so they cannot drift.

## On your own domain
- `public/robots.txt` is a static file that names `sign.tayon.app` in its `Sitemap:` line: change it to your host.
- Some CDNs block AI crawlers by default, whatever robots.txt says. Check with `curl -sI -A "GPTBot/1.2" https://sign.example.com/`.
- Submit `/sitemap.xml` to Google Search Console and Bing Webmaster Tools.

## Related

- [PAGES.md](PAGES.md): every public page, views, adding a page
- [LOCALIZATION.md](LOCALIZATION.md): locales and translation files

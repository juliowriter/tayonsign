# SEO & Marketing

Public, indexable pages of TayonSign in three languages, how they are presented to search engines and AI assistants, and how the app is localized.

## Documents

| Document | Description |
|----------|-------------|
| [SEO.md](SEO.md) | Head tags (title, canonical, hreflang, Open Graph, JSON-LD types), one canonical host (`Seo::canonical` on APP_URL) while several hosts can serve, optional `SS_LEGACY_HOSTS` redirect, robots policy + `SeoHeaders`, robots.txt, sitemap, llms.txt, what to change on your own domain |
| [PAGES.md](PAGES.md) | Every `Seo::PAGES` entry with EN/PT-BR/ES paths, USECASES/ARTICLES/LEGAL groups, route generation and names, `MarketingController` methods, each marketing view and partial, `Seo` helper list, `marketing.php` copy structure, how to add a page |
| [LOCALIZATION.md](LOCALIZATION.md) | Locales, `SetLocale` resolution order (marketing URL → session → user → browser), `/locale/{locale}` switch, envelope/email/certificate/disclosure language, translation files (`lang/*.json`, `marketing.php`, disclosures), how to add strings in all three languages |

## Quick Reference
- Locales `en`, `pt_BR`, `es`; URL prefixes none, `/pt-br`, `/es`; hreflang `en`, `pt-BR`, `es`, `x-default`
- Canonical is always `APP_URL`; navigation stays on the visitor's host; no host is redirected by default
- New UI string: `__('English')` + key in `lang/pt_BR.json` and `lang/es.json`; marketing copy in `lang/{en,pt_BR,es}/marketing.php` with the same shape
- Tests: `php artisan test --filter=SeoTest` and `--filter=LegacyHostTest`
- Indexing only when `APP_INDEXABLE` (default: `APP_ENV=production`); dev is noindex everywhere

# Public pages: catalogue, routes, views and copy

Every public (indexable) page of TayonSign with its URL in each locale, how routes are generated from `App\Support\Seo`, which view renders which page, where the copy lives, and the step-by-step for adding or changing a page. Read before editing marketing copy, adding a landing page or changing a public URL.

---

## Page catalogue (`Seo::PAGES`)

| Key | EN | PT-BR | ES | Type / view |
|---|---|---|---|---|
| `home` | `/` | `/pt-br` | `/es` | home: `marketing.home` (upload box `partials.start-box` + `marketing.partials.home-content`) |
| `how` | `/how-it-works` | `/pt-br/como-funciona` | `/es/como-funciona` | article |
| `verify` | `/verify` | `/pt-br/verificar` | `/es/verificar` | `marketing.verify` (ID lookup form → `POST /verify`) |
| `legal` | `/is-electronic-signature-legal` | `/pt-br/assinatura-eletronica-e-valida` | `/es/firma-electronica-es-legal` | article (ESIGN/UETA) |
| `real_estate` | `/real-estate-electronic-signature` | `/pt-br/assinatura-eletronica-imobiliaria` | `/es/firma-electronica-inmobiliaria` | use case (with notes box) |
| `contracts` | `/sign-contracts-online` | `/pt-br/assinar-contratos-online` | `/es/firmar-contratos-en-linea` | use case |
| `hr` | `/hr-onboarding-esignature` | `/pt-br/assinatura-documentos-rh` | `/es/firma-documentos-rrhh` | use case |
| `small_business` | `/free-esignature-small-business` | `/pt-br/assinatura-eletronica-gratis-empresas` | `/es/firma-electronica-gratis-empresas` | use case |
| `security` | `/security` | `/pt-br/seguranca` | `/es/seguridad` | article (+ "Download the TayonSign CA certificate" → `/trust/simplesign-ca.pem`) |
| `terms` | `/service-terms` | `/pt-br/termos-do-servico` | `/es/terminos-del-servicio` | article (Service Terms) |
| `disclosure` | `/esign-disclosure` | `/pt-br/divulgacao-assinatura-eletronica` | `/es/divulgacion-firma-electronica` | article; the body is `Disclosure::current()->html()` rendered from `resources/disclosures/{locale}.md` |

Groups:
- `Seo::USECASES` = `real_estate, contracts, hr, small_business` → `marketing.usecase`
- `Seo::ARTICLES` = `how, legal, security, terms, disclosure` → `marketing.article` (also the full text in `/llms-full.txt`)
- `Seo::LEGAL` = `terms, disclosure, security` → shown in the footer's legal row instead of the main link list

Not public pages (always noindex): `/verify/{ID}` results, `/documents`, `/e/*`, `/s/*`, auth, account, admin, report/unsubscribe.

## Routing

`routes/web.php` loops over `Seo::PAGES` and registers `GET <path>` → `MarketingController@page` with route defaults `seo_page` and `seo_locale`. Route names: `home` for the English home, otherwise `seo.<page>.<locale>` (e.g. `seo.legal.pt_BR`). Also: `/sitemap.xml` (`sitemap`), `/llms.txt` (`llms`), `/llms-full.txt` (`llms.full`).

`MarketingController`:

| Method | Does |
|---|---|
| `page()` | picks the view: `home` → `marketing.home`, `verify` → `marketing.verify`, use cases → `marketing.usecase`, else `marketing.article`; passes `$page` |
| `sitemap()` | `marketing.sitemap` with `Seo::sitemap()` rows, `application/xml` |
| `llms()` / `llmsFull()` | `marketing.llms` with `full` false/true, `text/plain` |

## `App\Support\Seo` helpers

| Helper | Returns |
|---|---|
| `url($page, $locale = current)` | navigation URL on the current host |
| `canonical($page, $locale = current)` | URL on `APP_URL` (canonical, hreflang, sitemap, JSON-LD) |
| `page()` | marketing page key of the current route, or null |
| `alternates($page)` | hreflang → canonical URL incl. `x-default` |
| `robots()`, `indexable()` | robots policy (see [SEO.md](SEO.md)) |
| `meta($page)`, `label($page)` | title/description and nav label in the current locale |
| `sitemap()` | `[url, alternates, page]` for each page × locale |
| `jsonLd($page)`, `faq($page)` | schema.org graph; FAQ list (`marketing.home.faq` or `marketing.pages.<page>.faq`) |
| `tayonUrl($path, $locale)` | tayon.ai link with `/pt-br/` or `/es/` prefix (footer Terms/Privacy) |
| `ogImage($locale)` | `public/images/og-<locale>.png`, falls back to `og-en.png` |
| constants | `HREFLANG`, `OG_LOCALE`, `PAGES`, `USECASES`, `ARTICLES`, `LEGAL`, `NOINDEX_FOLLOW` |

## Views

| View | Used for |
|---|---|
| `marketing/home.blade.php` | start box + `partials/home-content` (steps, features, trust, legal, Tayon, CTA, FAQ, related links) |
| `marketing/article.blade.php` | breadcrumb, hero with icon per page, optional `updated` line, sections (`h`, `p[]`, `list[]`), FAQ, CTA, related |
| `marketing/usecase.blade.php` | breadcrumb, hero, start box (`hero => false`), steps, body, optional notes, link to the legal page, FAQ, related |
| `marketing/verify.blade.php` | lookup form (ID input, max 14 chars, uppercase), sections, FAQ, related |
| `marketing/sitemap.blade.php`, `marketing/llms.blade.php` | crawl files |
| `marketing/partials/{faq,steps,related,home-content}.blade.php` | FAQ as native `<details>`, numbered steps, links to every other page in the current language |

Shared layout: `layouts/app.blade.php` (footer: all non-legal pages, the legal row, tayon.ai Terms/Privacy, language links that keep the same page via `Seo::url(page, locale)`).

## Copy (`lang/{en,pt_BR,es}/marketing.php`)

Top-level keys (same shape in every locale, enforced by a test):

| Key | Content |
|---|---|
| `app_name`, `lang_offer` | strings |
| `nav.<page>` | short label per page |
| `meta.<page>.{title,description}` | head tags |
| `features_list` | 14 features (JSON-LD `featureList`, llms.txt) |
| `common` | `try, related, faq_title, read_legal, verify_cta, tayon_cta, disclaimer` |
| `home` | `h1, lead, how_title, steps[], features_title, features, trust_*, legal_*, tayon_*, cta_*, faq[]` |
| `pages.<article>` | `h1, intro, [updated], sections[{h, p[], list[]}], [faq[]]` |
| `pages.<usecase>` | `h1, intro, steps_title, steps[{t, d}], body_title, body[], [notes_title, notes[]], faq[{q, a}]` |
| `pages.verify` | `h1, intro, label, button, hint, sections, faq` |
| `llms.summary` | llms.txt summary line |

## Adding a public page

1. Add `'<key>' => ['en' => '…', 'pt_BR' => 'pt-br/…', 'es' => 'es/…']` to `Seo::PAGES` (and to `USECASES` / `ARTICLES` / `LEGAL` if it belongs to a group; otherwise extend `MarketingController::page()` with its own view).
2. Add `nav.<key>`, `meta.<key>` and `pages.<key>` to **all three** `lang/*/marketing.php` with identical structure.
3. If it is an article or use case, add its icon to the `$icons` map of the view.
5. Run `php artisan test --filter=SeoTest` (page × locale indexable/localized, sitemap, llms, locale switch, copy shape) and `--filter=LegacyHostTest`.

Changing an existing path breaks indexed URLs; add a redirect route for the old path if you must.

# Localization (EN, PT-BR, ES)

How TayonSign picks a language per request, how marketing URLs carry their language, which translation files exist and what goes where, how emails/certificates/disclosures get their language, and the procedure for adding or changing strings in all three languages. Read before adding any user-facing text.

---

## Locales

`App\Http\Middleware\SetLocale::LOCALES` = `en` (English), `pt_BR` (Português), `es` (Español). Hreflang tags: `en`, `pt-BR`, `es` (`Seo::HREFLANG`); URL prefixes: none, `/pt-br`, `/es`. `<html lang>` is the locale with `_` → `-`.

## How a request's locale is chosen (`SetLocale`, web middleware group)

1. **Marketing URL:** if the route has a `seo_locale` default (every `Seo::PAGES` route), that locale wins and is saved in the session (`locale`), so the Livewire requests that follow stay in that language.
2. Otherwise the first of: session `locale` → signed-in user's `users.locale` → browser `Accept-Language` (`browserLocale()`: any `pt*` → `pt_BR`, `es*` → `es`, `en*` → `en`) → `en`.
3. Unknown values fall back to `en`.

## Switching language

- On marketing pages the language links point straight at the same page's alternate URL (`Seo::url($page, $code)`), in the topbar, the auth layout and the footer.
- Elsewhere they go to `GET /locale/{locale}` (route `locale`): stores the locale in the session, updates `users.locale` for a signed-in user, and redirects back. If the referer was a marketing page, it redirects to that page's URL in the new language; fallback is the home page of that language.
- Account → Profile also sets `users.locale` and the session (`Account\Profile`, validated against `SetLocale::LOCALES`).

## Language of things that outlive the request

| Item | Language |
|---|---|
| Envelope | `envelopes.locale` = sender's locale when the envelope is created (`EnvelopeService`) |
| Emails about an envelope | `Notifier::as()` switches to `envelopes.locale` while rendering, then restores |
| Certificate of Completion, stamped dates | `FinalizeEnvelopeJob` switches to `envelopes.locale`; date fields use `m/d/Y` for `en`, `d/m/Y` otherwise (`EnvelopeService::dateFormat`) |
| ESIGN disclosure shown to a signer | `Disclosure::current($envelope->locale)` from `resources/disclosures/{locale}.md` (falls back to `en`); a new version row is created automatically when the file's hash changes |
| New account | `users.locale` = locale at registration |
| `/llms.txt`, `/llms-full.txt` | English, with links to the PT-BR and ES pages |

## Translation files

| File | Holds | Rule |
|---|---|---|
| `lang/pt_BR.json`, `lang/es.json` | every UI string, keyed by the **English text** (`__('English text')`); 782 keys each | Both files must have the same keys and the same `:placeholders` |
| (no `lang/en.json`) | English is the key itself | — |
| `lang/{en,pt_BR,es}/marketing.php` | long public copy for the SEO pages (nav, meta, pages, FAQ, llms summary) | identical array shape in all three; `SeoTest::test_marketing_copy_has_the_same_shape_in_every_locale` fails otherwise |
| `lang/{en,pt_BR,es}/validation.php`, `pagination.php`; `lang/en/{auth,passwords}.php` | Laravel's own messages | keep the Laravel structure |
| `resources/disclosures/{en,pt_BR,es}.md` | ESIGN consumer disclosure (Markdown) | edit all three; versioning is automatic (`Disclosure::current()`) |

Use `trans('marketing.…')` for marketing copy and `__('…')` for everything else. Validation attribute names are passed as translated strings (e.g. `__('first reminder')`).

## Adding or changing a string

1. Write it in English in code: `{{ __('Send for signature') }}` / `__('Hello :name', ['name' => $n])`. Avoid concatenating translated fragments.
2. Add the exact English text as a key to **both** `lang/pt_BR.json` and `lang/es.json` with the translations, keeping placeholders identical. Keep both files valid JSON (`php -r 'json_decode(file_get_contents("lang/es.json"), flags: JSON_THROW_ON_ERROR);'`).
3. Changing the English text means renaming the key in both JSON files, or the other languages silently fall back to English.
4. Run `php artisan test --filter=TranslationsTest`: it extracts every literal `__('…')`/`__("…")` first argument from `app/`, `resources/views/` and `routes/web.php` (group keys like `marketing.*` excluded) and fails listing every key missing from `pt_BR.json` or `es.json`.
5. For marketing copy, edit all three `marketing.php` files in the same shape and run `php artisan test --filter=SeoTest`.
6. Descriptions in `meta.*.description` must stay ≤ 160 characters (checked by `SeoTest`).

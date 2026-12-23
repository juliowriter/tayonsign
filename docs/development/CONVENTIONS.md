# Coding conventions

These are the rules every change to TayonSign follows: strings and translations, file and audit handling, ownership, Livewire and Blade patterns, CSS, and server habits. Read this before writing code.

---

## Translations

- **Every user-facing string goes through `__('English text')`.** The English text is the key.
- Translations live in `lang/pt_BR.json` and `lang/es.json`. Both files must contain **every key, with the same placeholders** (`:n`, `:name` …). English needs no JSON file. `TranslationsTest` fails when a literal `__()` key is missing from either file.
- Long public copy (marketing pages, FAQ, meta) goes in `lang/{en,pt_BR,es}/marketing.php`, with the **same array shape** in all three. `SeoTest::test_marketing_copy_has_the_same_shape_in_every_locale` enforces this.
- The ESIGN disclosure text is in `resources/disclosures/{en,pt_BR,es}.md`. Editing it creates a new version automatically (`Disclosure::current()` hashes the text).
- After adding strings, extract the new `__()` keys and add them to both JSON files. There is no extractor package: grep the views and classes for `__('…')` and compare against the JSON keys.
- Names in copy: the product is **TayonSign**, the company is **Tayon**. The sender is `sign-notifications@tayon.app` with the name "TayonSign by Tayon".

## Data, files and evidence

- **Never write files outside `App\Services\Vault`.** Uploaded PDFs, signature images, sealed PDFs, certificates, template copies and exports are all vault files. Temporary plaintext comes from `Vault::toTemp()` / `tempPath()` and must be deleted right after use (a daily sweep catches leftovers).
- **Never log document contents.** Log metadata only.
- **Admins see metadata only.** Content access goes through `AdminFileController` (break-glass, with a reason, audited).
- **Audit events only through `AuditLog::record()`.** Never update or delete `audit_events` or `audit_checkpoints`: the model throws, and MariaDB triggers refuse.
- Envelope state changes belong in `EnvelopeService` (or `Lifecycle` for scheduled ones), never in components, and each transition writes an audit event.
- **Every email goes through `Notifier`**, which writes `email_log` and dispatches `SendMailJob`. Never call `RexsetMailer` from features.
- Deletions are **never silent**: notice first, grace period, then a tombstone (row, hashes and audit chain stay). See `Lifecycle`.

## Ownership and access

- Query owner data with `->ownedByVisitor()` (trait `OwnedByVisitor`). New owner-scoped rows get `fillOwner()`.
- **A non-owner gets 404, never 403.** Admin routes do the same (`AdminOnly`).
- Signer tokens are random and only their SHA-256 is stored. Look them up with `Recipient::findByToken()`.
- Use signed URLs (`URL::temporarySignedRoute`) for participant links. They are bound to the host they were issued on.

## Livewire and Blade

- Livewire 3 components in `app/Livewire/*`, with their views in `resources/views/livewire/*`. Set the layout with `#[Layout('layouts.app'|'layouts.auth'|'layouts.sign')]`.
- Feedback: `$this->dispatch('toast', type: 'success'|'error'|'info', text: __('…'))`.
- Every validated property needs a visible `@error('prop')` in the view, near the input. The global commit hook toasts errors that are not displayed, but that is a safety net, not the design.
- **Bot protection:**
  - Use the `ProtectsForm` trait in the component, put `<x-bot-protection action="…">` **above** the submit button, and call `$this->passesBotCheck('action')` first thing in the action.
  - Never use it on signing.
  - Turnstile runs once per browser session (`HumanCheck`).
- **Livewire does not execute inline `<script>` that arrives in a re-render.** Put reusable JS in global helpers (`layouts/partials/scripts.blade.php`) or `public/js/simplesign.js`, and call them from `x-data`.
- Use `wire:ignore` around third-party widgets (Turnstile, pdf.js canvases, signature pad).
- **Avoid inline `@php(...)` with nested parentheses in Blade.** Use `@php … @endphp` blocks.
- Links:
  - Use `Seo::url($page)` for public pages and `route()` for app pages.
  - Use `Seo::canonical()` only for canonical, hreflang and sitemap URLs, which always point at `APP_URL`.
  - Navigation stays on the host the visitor used, so alternate hosts keep working.

## CSS and assets

- Use the `--ss-*` CSS tokens (see `docs/architecture/FRONTEND.md`). Both themes must work: dark is the default, light is optional.
- Only use icons that exist in `public/plugins/mdi/css/materialdesignicons.min.css`.
- No build step. After editing `simplesign.css` or `simplesign.js`, bump `asset_version` in `config/app.php` (one place).
- Libraries are self-hosted in `public/plugins` and fonts in `public/fonts`. External scripts are limited to Cloudflare Turnstile.

## Configuration

- Tunables go in `config/simplesign.php`, read via `config('simplesign.…')`, with env overrides named `SS_*`. Never call `env()` outside config files (config is cached in prod).
- External services go in `config/services.php` (`tayon`, `rexset`).
- `.env` is never committed or synced. Document new variables in `.env.example` (names and safe defaults only) and in `docs/environments/`.

## Server habits

- After running artisan as root: `chown -R nginx:nginx storage bootstrap/cache`.
- Make an admin: `php artisan simplesign:make-admin email@example.com`.
- Tests must pass before every deploy (see `docs/environments/DEPLOYMENT.md`).

## Git

- Runtime data never goes into git: `storage/app/*`, sessions, cache, compiled views and logs are ignored.

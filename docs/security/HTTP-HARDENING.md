# HTTP hardening

Response headers, cookie flags, nginx rules and what is reachable from the web (including why `docs/` is not). Reference this when adding routes that serve files, changing middleware or vhosts.

---

## SecurityHeaders middleware (`app/Http/Middleware/SecurityHeaders.php`)
Appended to the `web` group in `bootstrap/app.php`; runs on every web response.

| Header | Value |
|---|---|
| `Strict-Transport-Security` | `max-age=31536000; includeSubDomains` (only when the request is HTTPS) |
| `X-Content-Type-Options` | `nosniff` |
| `Referrer-Policy` | `strict-origin-when-cross-origin` (signing tokens in `/s/{token}` never leak to other sites) |
| `X-Frame-Options` | `DENY` (no page can be framed: protects the signing and consent pages from clickjacking) |
| `Permissions-Policy` | `camera=(), microphone=(), geolocation=(), payment=()` |
| `Cache-Control` | on `s/*`, `e/*`, `verify*`, `admin*`, `account*`: `private, no-cache`, unless the response already says `no-store` |

There is no Content-Security-Policy header. Third-party scripts are limited to Cloudflare Turnstile (`challenges.cloudflare.com`, loaded on demand); everything else (pdf.js, signature_pad, fonts, theme) is self-hosted.

File responses (`Vault::response()`) send `Cache-Control: private, no-store, max-age=0` and an explicit `Content-Disposition`; the audit JSON download sends `private, no-store`.

Other header middleware: `SeoHeaders` adds `X-Robots-Tag` to non-public pages ([../seo-marketing/SEO.md](../seo-marketing/SEO.md)); `LegacyHostRedirect` (global, prepended) optionally 301s legacy hosts (`SS_LEGACY_HOSTS`, empty in prod).

## Proxies
`config/trustedproxy.php` lists the proxies whose `X-Forwarded-*` headers are believed: Cloudflare's ranges by default, or `TRUSTED_PROXIES`. From any other address the headers are ignored, so a direct request cannot fake its IP (`TrustedProxyTest`). `AppServiceProvider` forces the `https` scheme when `APP_URL` is https.

## Cookies

| Cookie | Encrypted | Flags | Lifetime |
|---|---|---|---|
| Laravel session | yes | `httpOnly`, `SameSite=Lax`, `secure` via `SESSION_SECURE_COOKIE=true` on prod | `SESSION_LIFETIME` (120 min); prod `SESSION_DRIVER=file` |
| `remember_web_*` | yes | Laravel default | login "remember me" (checked by default), register always remembers |
| `XSRF-TOKEN` | yes | Laravel default | session |
| `ss_guest` | **no** (UUID, excluded from encryption) | `httpOnly`, `SameSite=Lax` | 2 years |
| `ss_sender` | yes | `httpOnly`, `SameSite=Lax` | 30 days (`links.sender_cookie_days`), expiry also inside the value |

CSRF: standard Laravel `VerifyCsrfToken` on the web group; Livewire requests carry the token. Signed public form posts (`/report`, `/unsubscribe`) are normal CSRF-protected forms.

## nginx

A full example is in [../environments/SETUP.md](../environments/SETUP.md).

| Rule | Value |
|---|---|
| Webroot | the `public/` folder only |
| HTTP → HTTPS | `return 301 https://$host$request_uri` |
| Upload size | `client_max_body_size 30m` (app limit 25 MB) |
| Dotfiles | `location ~ /\.(?!well-known) { deny all; }` |
| Development servers | `X-Robots-Tag: noindex, nofollow` always |

## What the web can reach
Only files under `public/` and Laravel routes. Everything else in the project (including `docs/`, `ops/`, `storage/`, `.env`, `resources/`) is **outside the webroot**: a request such as `/docs/INDEX.md` is not a file in `public/`, falls through to Laravel and gets 404. Keep it that way:
- `tests/Feature/DocsNotPublicTest.php` fails if `public/docs` appears or a docs URL stops returning 404;
- never symlink `docs/`, `storage/` or `ops/` into `public/` (`php artisan storage:link` is not used: `/public/storage` is gitignored and absent);
- the vault lives in `storage/app/private/vault` and is only served through `FileController` / `AdminFileController`;
- promo images are served by the `/promo/{file}` route from `storage/app/private/promos` (hashed names only).

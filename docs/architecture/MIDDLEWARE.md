# Middleware

This page covers every app middleware: what it does, where it is registered (all in `bootstrap/app.php`) and the order it runs in. Read it before you change headers, locale handling, guest identity, blocking or the old-domain behaviour.

---

## Registration (`bootstrap/app.php`)

```php
// trusted proxies: config/trustedproxy.php (Cloudflare ranges, or TRUSTED_PROXIES)
$middleware->encryptCookies(except: ['ss_guest']);    // the guest id cookie is a plain UUID
$middleware->prepend(LegacyHostRedirect::class);      // GLOBAL, before routing
$middleware->web(append: [
    EnsureGuestToken::class, SetLocale::class, EnsureNotBlocked::class, SeoHeaders::class, SecurityHeaders::class,
]);
$middleware->alias(['admin' => AdminOnly::class]);
$middleware->redirectGuestsTo(fn () => route('login'));
$middleware->redirectUsersTo(fn () => \App\Support\Seo::url('home'));
```

How a request passes through:

1. `LegacyHostRedirect` (global).
2. Laravel's global stack (TrustProxies and the others).
3. The `web` group: cookies, session, CSRF, bindings.
4. The appended web middleware, in this order: `EnsureGuestToken` → `SetLocale` → `EnsureNotBlocked` → `SeoHeaders` → `SecurityHeaders`.
5. Route middleware: `auth`, `guest`, `admin`, `signed`, `throttle:*`.

`SeoHeaders` and `SecurityHeaders` change the **response** after `$next()`.

## Reference

| Middleware | Scope | Behaviour |
|---|---|---|
| `LegacyHostRedirect` | global (prepended) | When the request host is in `config('simplesign.legacy_hosts')` (`SS_LEGACY_HOSTS`, comma-separated), it 301s **GET/HEAD** requests to `APP_URL` + the request URI. It never redirects other methods, URLs carrying `?signature=` (signed URLs are bound to their host), `livewire/*` or `up`. It is global so that unknown paths redirect too. Empty by default: every host that reaches the app is served in place. |
| `EnsureGuestToken` | web | Calls `Visitor::reset()` first, so no identity leaks between requests in long-running workers or tests. It reads the `ss_guest` cookie (`Visitor::COOKIE`). If the cookie is missing or not a UUID, it queues a new UUID cookie (2 years, `httpOnly`, `SameSite=Lax`, **not encrypted**). Then it calls `Visitor::setGuestToken()`. |
| `SetLocale` | web | Locales are `SetLocale::LOCALES` = `en`, `pt_BR`, `es`. A route default `seo_locale` (the public page URLs) wins and is stored in `session.locale`, so the Livewire requests that follow keep the same language. Otherwise the order is `session.locale`, then `users.locale`, then the browser's `Accept-Language` (`browserLocale()`: pt\* → `pt_BR`, es\* → `es`, en\* → `en`), then `en`. `browserLocale($req, null)` is also used by `layouts/app` for the "view this page in your language" offer. |
| `EnsureNotBlocked` | web | When `$request->user()?->isBlocked()`, it logs the user out, invalidates the session, regenerates the token and redirects to `login` with a flash `error`. |
| `SeoHeaders` | web (response) | When `Seo::indexable()` is false (non-public pages, or `APP_INDEXABLE=false`) and the response has no `X-Robots-Tag` yet, it sets `X-Robots-Tag: Seo::robots()`. It skips `sitemap.xml`, `robots.txt`, `llms.txt` and `llms-full.txt`. |
| `SecurityHeaders` | web (response) | Sets `Strict-Transport-Security: max-age=31536000; includeSubDomains` (only on https), `X-Content-Type-Options: nosniff`, `Referrer-Policy: strict-origin-when-cross-origin`, `X-Frame-Options: DENY` and `Permissions-Policy: camera=(), microphone=(), geolocation=(), payment=()`. On `s/*`, `e/*`, `verify*`, `admin*` and `account*` it also sets `Cache-Control: private, no-cache`, unless the response already says `no-store` (file downloads send `private, no-store`). |
| `AdminOnly` (`admin`) | route alias | `abort_unless($request->user()?->is_admin, 404)`. Non-admins get 404, never 403. |

## Framework middleware used by routes

| Alias | Where | Note |
|---|---|---|
| `auth` | account, templates, logout, admin | Guests are redirected to `/login` |
| `guest` | login, register, forgot/reset password | Signed-in users go to the localized home |
| `signed` | `/sender/magic`, `/d/{recipient}/{file}`, report and unsubscribe | The signature covers the host |
| `throttle:{name}` | see [ROUTES.md](ROUTES.md) | Named limiters in `AppServiceProvider` |

## Adding a middleware

1. Create it in `app/Http/Middleware`.
2. Register it in `bootstrap/app.php`: `web(append: …)` for page requests, `prepend` for global, or `alias` for per-route use.
3. Header-only middleware must work on file responses too. Downloads come from `Vault::response()` as streamed responses.
4. Update this page and [ROUTES.md](ROUTES.md).

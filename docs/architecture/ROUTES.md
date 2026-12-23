# Routes and rate limits

This page lists every HTTP route in `routes/web.php` with its name, handler and middleware, and gives the exact limits of every named rate limiter. Use it to find the handler for a URL, or to check which throttle protects an endpoint.

---

## Conventions

- Every route is in the `web` group. That group appends `EnsureGuestToken`, `SetLocale`, `EnsureNotBlocked`, `SeoHeaders` and `SecurityHeaders`. `LegacyHostRedirect` runs globally, before routing. See [MIDDLEWARE.md](MIDDLEWARE.md).
- `{envelope}` and `{template}` bind by **`uuid`**: their `getRouteKeyName()` returns `uuid`. `{recipient}`, `{document}`, `{user}` and `{export}` use the default binding.
- Ownership is checked **inside** each component or controller, through `OwnedByVisitor`. A non-owner gets **404, never 403**. Admin routes also return 404 to non-admins (`AdminOnly`).
- `signed` means Laravel's `ValidateSignature` middleware. A signature covers the full URL **including the host**, so a signed link only works on the host it was issued for.
- List the routes with `php artisan route:list --except-vendor -v`.

## Public pages (generated)

```php
foreach (Seo::PAGES as $page => $paths) foreach ($paths as $locale => $path)
    Route::get($path ?: '/', [MarketingController::class, 'page'])
        ->name($page === 'home' && $locale === 'en' ? 'home' : "seo.$page.$locale")
        ->defaults('seo_page', $page)->defaults('seo_locale', $locale);
```

- Each page and locale gets one GET route, handled by `MarketingController@page`.
- Names are `home` (English home) or `seo.{page}.{locale}`, with locales `en`, `pt_BR` and `es`.
- English paths have no prefix. The other locales are prefixed `/pt-br/…` and `/es/…`.
- The pages are `home`, `how`, `verify`, `legal`, `security`, `terms`, `disclosure`, `real_estate`, `contracts`, `hr` and `small_business`: 33 routes in total.
- **Build links with `Seo::url($page, $locale)` and canonical URLs with `Seo::canonical()`.** Never hard-code these paths.
- The full path list and the SEO rules are in `docs/seo-marketing/`.

| Method | URI | Name | Handler |
|---|---|---|---|
| GET | `/sitemap.xml` | `sitemap` | `MarketingController@sitemap` |
| GET | `/llms.txt` | `llms` | `MarketingController@llms` |
| GET | `/llms-full.txt` | `llms.full` | `MarketingController@llmsFull` |

## Verification (public)

| Method | URI | Name | Handler | Middleware |
|---|---|---|---|---|
| GET | `/verify/{verificationId}` | `verify.show` | `VerifyController@show` | `throttle:verify`; ID `[0-9A-Za-z]{10}` |
| POST | `/verify/{verificationId}/copy` | `verify.copy` | `VerifyController@requestCopy` | `throttle:verify` |
| POST | `/verify` | `verify.lookup` | `VerifyController@lookup` | `throttle:verify` |
| GET | `/trust/simplesign-ca.pem` | `trust.ca` | `VerifyController@caCertificate` | (none) |

The landing page `/verify` itself is the SEO route `seo.verify.en`. The pages under `/verify/{ID}` are `noindex`.

## Senders (guests and accounts)

| Method | URI | Name | Handler | Middleware |
|---|---|---|---|---|
| GET | `/documents` | `envelopes.index` | `Livewire\Envelopes\Index` | (none) |
| POST | `/envelopes` | `envelopes.create` | `UploadController@create` | `throttle:uploads` |
| POST | `/e/{envelope}/documents` | `envelopes.documents.add` | `UploadController@add` | `throttle:uploads` |
| GET | `/e/{envelope}/edit` | `envelopes.edit` | `Livewire\Envelopes\Editor` | (none) |
| GET | `/e/{envelope}` | `envelopes.show` | `Livewire\Envelopes\Show` | (none) |
| GET | `/e/{envelope}/doc/{document}` | `envelopes.document` | `FileController@ownerDocument` | `throttle:files` |
| GET | `/e/{envelope}/download/{file}` | `envelopes.download` | `FileController@ownerDownload` | `throttle:files`; `file` ∈ `final`, `certificate`, `audit` |
| GET | `/sender/magic` | `sender.magic` | `PublicController@magic` | `signed` |

## Tayon launch

| Method | URI | Name | Handler | Middleware |
|---|---|---|---|---|
| GET | `/tayon/connect?code=` | `tayon.connect` | `TayonLaunchController@connect` | `throttle:tayon-connect` |
| GET | `/tayon/link` | `tayon.link` | `Livewire\Auth\TayonLink` | (none; needs the pending session) |
| GET | `/tayon/link/confirm/{user}/{nonce}` | `tayon.link.confirm` | `TayonLaunchController@confirm` | `throttle:tayon-connect`; signature checked in the controller (friendly page instead of 403) |

All `/tayon/*` responses: `Cache-Control: no-store, private`, `Referrer-Policy: no-referrer`. See [../tayon-integration/LAUNCH.md](../tayon-integration/LAUNCH.md).

## Signers (no account)

| Method | URI | Name | Handler | Middleware |
|---|---|---|---|---|
| GET | `/s/{token}` | `sign.show` | `Livewire\Sign\Session` | `throttle:sign` |
| GET | `/s/{token}/doc/{document}` | `sign.document` | `FileController@signerDocument` | `throttle:sign` |
| GET | `/s/{token}/download/{file}` | `sign.download` | `FileController@signerDownload` | `throttle:sign`; `file` ∈ `original`, `final`, `certificate` |
| GET | `/d/{recipient}/{file}` | `files.participant` | `FileController@participantDownload` | `signed`, `throttle:files`; `file` ∈ `final`, `certificate` |

`{token}` is the 48-character raw signing token. Only its SHA-256 is stored, and `Recipient::findByToken()` looks it up.

## Abuse report and opt-out (links in every email)

All four routes use `signed` and `throttle:public-forms`.

| Method | URI | Name | Handler |
|---|---|---|---|
| GET | `/report/{recipient}` | `report.show` | `PublicController@reportForm` |
| POST | `/report/{recipient}` | `report.store` | `PublicController@report` |
| GET | `/unsubscribe/{recipient}` | `unsubscribe.show` | `PublicController@unsubscribeForm` |
| POST | `/unsubscribe/{recipient}` | `unsubscribe.store` | `PublicController@unsubscribe` |

## Locale

| Method | URI | Name | Handler |
|---|---|---|---|
| GET | `/locale/{locale}` | `locale` | Closure |

The closure works in three steps:
1. It stores `session.locale`, and `users.locale` when someone is signed in.
2. If the referer is a public page, it redirects to that page's alternate in the new language.
3. Otherwise it redirects back, falling back to `Seo::url('home', $locale)`.

## Auth

| Method | URI | Name | Handler | Middleware |
|---|---|---|---|---|
| GET | `/login` | `login` | `Livewire\Auth\Login` | `guest` |
| GET | `/register` | `register` | `Livewire\Auth\Register` | `guest` |
| GET | `/forgot-password` | `password.request` | `Livewire\Auth\ForgotPassword` | `guest` |
| GET | `/reset-password/{token}` | `password.reset` | `Livewire\Auth\ResetPassword` | `guest` |
| POST | `/logout` | `logout` | Closure (logout, invalidate the session, go to `home`) | `auth` |

Guests who hit an `auth` route are redirected to `route('login')`. Signed-in users who hit a `guest` route go to `Seo::url('home')` (set in `bootstrap/app.php`).

## Account (signed in)

| Method | URI | Name | Handler | Middleware |
|---|---|---|---|---|
| GET | `/account` | `account` | `Livewire\Account\Profile` | `auth` |
| GET | `/account/export/{export}` | `account.export.download` | `FileController@export` | `auth` |
| GET | `/templates` | `templates.index` | `Livewire\Templates\Index` | `auth` |

## Promo images

| Method | URI | Name | Handler |
|---|---|---|---|
| GET | `/promo/{file}` | `promo.image` | Closure: serves `storage/app/private/promos/{file}` with `Cache-Control: public, max-age=31536000, immutable`; `file` must match `[a-f0-9]{40}\.(jpg\|png\|webp\|gif)` |

## Admin

Every admin route uses `auth` and `admin` (`AdminOnly`, which returns 404 to non-admins), has the prefix `/admin` and a name starting with `admin.`.

| Method | URI | Name | Handler |
|---|---|---|---|
| GET | `/admin` | `admin.dashboard` | `Livewire\Admin\Dashboard` |
| GET | `/admin/users` | `admin.users` | `Livewire\Admin\Users` |
| GET | `/admin/users/{user}` | `admin.users.show` | `Livewire\Admin\UserShow` |
| GET | `/admin/envelopes` | `admin.envelopes` | `Livewire\Admin\Envelopes` |
| GET | `/admin/envelopes/{envelope}` | `admin.envelopes.show` | `Livewire\Admin\EnvelopeShow` |
| GET | `/admin/envelopes/{envelope}/file/{file}` | `admin.envelopes.file` | `AdminFileController@show` (break-glass; `?grant=` = one-time session grant from `EnvelopeShow::openFile`, holding a reason of at least 10 characters; otherwise 422) |
| GET | `/admin/abuse` | `admin.abuse` | `Livewire\Admin\Abuse` |
| GET | `/admin/emails` | `admin.emails` | `Livewire\Admin\Emails` |
| GET | `/admin/health` | `admin.health` | `Livewire\Admin\Health` |
| GET | `/admin/promos` | `admin.promos` | `Livewire\Admin\Promos` |

## Framework routes

| Method | URI | Source |
|---|---|---|
| GET | `/up` | Laravel health check (`withRouting(health: '/up')`) |
| POST | `/livewire/update`, `/livewire/upload-file` | Livewire |
| GET | `/livewire/livewire.js`, `/livewire/preview-file/{filename}` | Livewire |
| GET/PUT | `/storage/{path}` | Laravel 12 local-disk `serve => true` (`config/filesystems.php`); temporary signed URLs only |

## Named rate limiters

All of them are defined in `AppServiceProvider::boot()`. `$who` is `u{user_id}` for a signed-in user, otherwise `ip{ip}`.

| Name | Limits | Used by |
|---|---|---|
| `uploads` | 60/min per `$who` **and** 600/hour per IP | `POST /envelopes`, `POST /e/{envelope}/documents` |
| `files` | 240/min per `$who` | owner document and downloads, `/d/{recipient}/{file}` |
| `sign` | 120/min per IP | `/s/{token}` and its document and downloads |
| `verify` | 30/min **and** 1000/day per IP | `/verify/*` |
| `public-forms` | 10/min **and** 60/hour per IP | report and unsubscribe |
| `tayon-connect` | 30/min per IP | `/tayon/connect`, `/tayon/link/confirm/*` |

### Limits inside components

These use `RateLimiter::tooManyAttempts` / `hit` directly, not route middleware.

| Where | Limit |
|---|---|
| `Auth\Login::authenticate` | 6 attempts / 300 s per IP + email, cleared on success |
| `Auth\Register::register` | 5 / hour |
| `Auth\ForgotPassword::send` | 5 / hour |
| `Envelopes\Index::sendLink` (guest manage link) | 5 / hour per IP (silently skipped past the limit) |
| `Sign\Session::sendOtp` | 5 codes / hour per recipient |
| `Sign\Session::adopt` | 30 / 10 min per recipient |
| `VerifyController::requestCopy` | 5 / hour per IP |
| `Envelopes\Show::remind` | 1 manual reminder per recipient per 6 hours |

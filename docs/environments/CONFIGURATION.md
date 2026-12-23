# Configuration: environment variables and config files

Every environment variable TayonSign reads, its default, what it does and where it is read, plus the keys of `config/simplesign.php` that are not env-driven. Use it when editing a `.env`, adding a setting or debugging behaviour that differs between dev and prod. Values (keys, passwords) are never written here; they live only in each server's `.env` (`root:nginx 640` in production).

---

## Rules

- `.env` is never committed or overwritten by a deploy. `.env.example` lists the app-specific names.
- Prod runs `config:cache`: after editing the prod `.env`, run `php artisan config:cache`, restart php-fpm and the worker (see [DEPLOYMENT.md](DEPLOYMENT.md)). On dev, `php artisan config:clear`.
- `env()` is only called inside `config/*.php`; app code reads `config(...)`.

## Application (`config/app.php`)

| Variable | Default | Meaning |
|---|---|---|
| `APP_NAME` | `Laravel` | Set to `TayonSign` |
| `APP_ENV` | `production` | `local` on dev, `production` on prod |
| `APP_DEBUG` | `false` | `false` in prod |
| `APP_URL` | `http://localhost` | **Canonical host** (for example `https://sign.example.com`). Used by `Seo::canonical` (canonical, hreflang, sitemap, JSON-LD, llms.txt), by `LegacyHostRedirect` as the redirect target, and to force `https` URLs (`AppServiceProvider::boot` when it starts with `https://`) |
| `TRUSTED_PROXIES` | Cloudflare's ranges | Comma list of proxies allowed to set the visitor's IP (`config/trustedproxy.php`). Never `*` on a server reachable directly |
| `APP_INDEXABLE` | `APP_ENV === 'production'` | `false` = every response is `noindex, nofollow` (`Seo::robots`) |
| `APP_KEY` / `APP_PREVIOUS_KEYS` | — | Laravel encryption (cookies, sessions, `encrypted` casts such as `tayon_connections.token` and `email_log.html`). Not used for documents |
| `APP_LOCALE` / `APP_FALLBACK_LOCALE` / `APP_FAKER_LOCALE` | `en` / `en` / `en_US` | Default locale; the request locale is set by `SetLocale` |
| `APP_MAINTENANCE_DRIVER` / `APP_MAINTENANCE_STORE` | `file` / `database` | Laravel maintenance mode |
| `BCRYPT_ROUNDS` | 12 | Password hashing |
| (no env) `app.asset_version` | see the file | `?v=` cache-busting of the app's CSS/JS; bump it in `config/app.php` whenever `public/css` or `public/js` change |

## TayonSign (`config/simplesign.php`)

| Variable | Config key | Default | Meaning |
|---|---|---|---|
| `SS_VAULT_KEY` | `vault.key` | — (required) | base64 of 32 random bytes; wraps every per-file key in the vault (`App\Services\Vault`). **Never lose or rotate it** without a re-encryption script |
| `SS_MAX_MB` | `uploads.max_mb` | 25 | Max PDF size (also the Tayon import limit) |
| `SS_MAX_PAGES` | `uploads.max_pages` | 200 | Max pages per PDF |
| `SS_MAX_DOCUMENTS` | `uploads.max_documents` | 5 | PDFs per envelope |
| `SS_MAX_RECIPIENTS` | `uploads.max_recipients` | 25 | Recipients per envelope |
| `SS_MAX_FIELDS` | `uploads.max_fields` | 500 | Fields per envelope |
| `SS_GUEST_RCPT_HOUR` / `SS_GUEST_RCPT_DAY` | `velocity.guest.*` | 20 / 60 | Distinct new recipients a guest sender may email per hour/day before the envelope is held (`AbuseGuard`) |
| `SS_USER_RCPT_HOUR` / `SS_USER_RCPT_DAY` | `velocity.user.*` | 100 / 500 | Same for accounts |
| `SS_TAYON_RCPT_HOUR` / `SS_TAYON_RCPT_DAY` | `velocity.tayon.*` | 300 / 2000 | Same for envelopes linked to a Tayon connection |
| `SS_SAME_DOC_DAY` | `velocity.same_document_day` | 40 | Same PDF (sha256) to more distinct recipients in 24 h → held |
| `SS_QPDF` / `SS_PDFINFO` | `pdf.qpdf` / `pdf.pdfinfo` | `/usr/bin/qpdf` / `/usr/bin/pdfinfo` | PDF tools (`PdfTools`) |
| `SS_SEAL_DIR` | `seal.dir` | `/etc/simplesign` | Seal key/certs; dev uses `/etc/simplesign/dev` |
| `SS_PYTHON` | `seal.python` | `/opt/simplesign/pyhanko/bin/python` | Interpreter for `ops/seal/seal.py` |
| `SS_TSA_URLS` | `seal.tsa_urls` | `http://timestamp.digicert.com,https://freetsa.org/tsr` | Comma list, tried in order |
| `SS_SEAL_ENABLED` | `seal.enabled` | `true` | `false` skips the PAdES seal (hash record only); tests and machines without pyHanko |
| `TURNSTILE_SITE_KEY` / `TURNSTILE_SECRET_KEY` | `simplesign.turnstile.site_key` / `.secret` | — | Cloudflare Turnstile; empty = human check disabled |
| `SS_LEGACY_HOSTS` | `legacy_hosts` | empty | Comma list of hosts whose GET/HEAD page views get a 301 to `APP_URL` + same URI (`LegacyHostRedirect`; skips `?signature=` URLs, `livewire/*`, `up`). Empty: every host is served in place |

Fixed keys in `config/simplesign.php` (edit the file, not the env):

| Key | Value | Meaning |
|---|---|---|
| `velocity.max_links` | 3 | More links in a message → held |
| `velocity.blocked_link_hosts` | bit.ly, tinyurl.com, t.co, goo.gl, is.gd, ow.ly, buff.ly, rebrand.ly, cutt.ly, shorturl.at, tiny.cc, rb.gy | URL shorteners → held |
| `envelope.default_expiry_days` / `max_expiry_days` | 30 / 120 | Expiry offered in the editor / upper bound |
| `envelope.reminder_first_days` / `reminder_every_days` / `reminder_max` | 2 / 3 / 3 | Reminder defaults |
| `links.download_ttl_days` | 7 | Signed participant download links |
| `links.manage_ttl_days` | 7 | Guest sender magic link |
| `links.sender_cookie_days` | 30 | Verified guest email remembered (`ss_sender` cookie) |
| `links.otp_ttl_minutes` / `otp_max_attempts` | 10 / 5 | Email codes (sender and recipient) |
| `retention.draft_days` | 30 | Inactive drafts deleted after notice |
| `retention.closed_days` | 90 | Voided/declined/expired deleted after notice |
| `retention.notice_days` | 7 | Notice before any deletion |
| `retention.owner_delete_grace_days` | 7 | Download window after an owner deletes |
| `retention.export_ttl_days` | 7 | Account export ZIP lifetime |
| `vault.root` | `storage/app/private/vault` | Vault directory |
| `seal.script` | `ops/seal/seal.py` | pyHanko wrapper |

## Services (`config/services.php`)

| Variable | Config key | Default | Meaning |
|---|---|---|---|
| `REXSET_EMAIL_API_URL` | `rexset.url` | `https://send.rexset.com/send.php` | Mail API (`RexsetMailer`) |
| `REXSET_EMAIL_API_KEY` | `rexset.key` | — | Mail API key |
| `MAIL_FROM_ADDRESS` | `rexset.from` | `sign-notifications@tayon.app` | Sender mailbox (also `mail.from.address`) |
| `MAIL_FROM_NAME` | `rexset.from_name` | `TayonSign by Tayon` | Sender name; envelope emails to people other than the owner use "‹Sender› via TayonSign" |
| `TAYON_API_URL` | `tayon.api_url` | set in the file | Tayon email validator |
| `TAYON_VALIDATE_EMAIL_TOKEN` | `tayon.validate_token` | — | Tayon Integration Key for the validator (1 credit per check) |
| `TAYON_VALIDATE_EMAIL_FAKE` | `tayon.validate_fake` | `false` | `true` = `FakeEmailValidator` |
| `TAYON_SIGN_API_URL` | `tayon.sign_url` | `https://app.tayon.ai` | Base of `/api/v1/sign/*` (CRM integration) |
| `TAYON_SIGN_FAKE` | `tayon.sign_fake` | `false` | `true` = `FakeTayonSign` demo CRM (`.env.example` ships `true`) |
| `TAYON_SIGN_ENABLED` | `tayon.sign_enabled` | `true` | `false` hides every CRM button (emergency switch) |
| `TAYON_APP_URL` | `tayon.app_url` | `https://app.tayon.ai` | Tayon app for the launch code exchange |
| `TAYON_LAUNCH_SECRET` | `tayon.launch_secret` | — | Shared secret issued by Tayon, 64 hex |
| `TAYON_LAUNCH_FAKE` | `tayon.launch_fake` | `false` | `true` = `FakeTayonLaunch` (tests) |

## Laravel framework variables in use

| Variable | Suggested production value | Notes |
|---|---|---|
| `DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | `mariadb` or `mysql` and your credentials | Tests: sqlite in-memory (`phpunit.xml`) |
| `SESSION_DRIVER`, `SESSION_LIFETIME`, `SESSION_SECURE_COOKIE` | `file`, 120, `true` | |
| `CACHE_STORE` | `file` | rate limiters, promo slots (`promo:{key}`), admin vault-size stat, `queue:restart` signal, fake-Tayon uploads |
| `QUEUE_CONNECTION` | `database` | tables `jobs`, `failed_jobs` (see [SCHEDULER-QUEUE.md](SCHEDULER-QUEUE.md)) |
| `LOG_CHANNEL`, `LOG_STACK`, `LOG_LEVEL` | `stack`, `single` | `storage/logs/laravel.log` |
| `FILESYSTEM_DISK` | `local` | files never go through Storage disks directly; the vault writes its own paths |
| `MAIL_MAILER` | `log` | Laravel's mailer is not used for delivery (Rexset API instead) |

Every other variable read by `config/*.php` (Redis, Memcached, SQS, AWS, Postmark, Resend, Slack, Papertrail, SMTP `MAIL_*`, extra `SESSION_*`/`DB_*`/`AUTH_*`/`LOG_*` options) is a stock Laravel setting that TayonSign does not set or use: the defaults apply.

## Files that hold other configuration

| File | What |
|---|---|
| `bootstrap/app.php` | middleware stack (global `LegacyHostRedirect`; web group `EnsureGuestToken`, `SetLocale`, `EnsureNotBlocked`, `SeoHeaders`, `SecurityHeaders`), `ss_guest` cookie not encrypted, `admin` alias, trusted proxies (see `config/trustedproxy.php`), health route `/up` |
| `app/Providers/AppServiceProvider.php` | container bindings (`TayonSign` → fake/real, `EmailValidator` → fake/real), named rate limiters `uploads`, `files`, `sign`, `verify`, `public-forms` |
| `routes/console.php` | artisan commands and the schedule |
| `phpunit.xml` | test env (sqlite, fakes, sealing off) |

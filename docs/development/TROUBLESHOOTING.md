# Troubleshooting

These are known pitfalls in TayonSign, each with its symptom, cause and fix. Check here before you debug something from scratch.

---

## Server and deploy

| Symptom | Cause | Fix |
|---|---|---|
| 500 errors or "Permission denied" writing `storage/framework/*` or `bootstrap/cache/*.php` after running artisan | Artisan run as root creates root-owned cache and log files that php-fpm (user nginx) cannot write | `chown -R nginx:nginx storage bootstrap/cache`. Do it **after** the cache commands and `queue:restart` |
| New code not live after deploy, old behaviour persists | `systemctl reload php-fpm` keeps OPcache; the queue worker holds the old code | `systemctl restart php-fpm` (restart, not reload) and `php artisan queue:restart` + `supervisorctl restart simplesign-queue` |
| php-fpm cannot write `storage/` although ownership is right | SELinux enforcing: wrong context | `chcon -R -t httpd_sys_rw_content_t storage bootstrap/cache` (and `restorecon -R` on the app dir). New nginx confs: `restorecon -v /etc/nginx/conf.d/<file>` |
| `composer install` as root refuses or warns | Composer refuses root without the flag | `COMPOSER_ALLOW_SUPERUSER=1` |
| `.env` change ignored on prod | Config is cached (`config:cache`) | `php artisan config:clear` / rerun `config:cache`, then chown |
| Migration fails creating triggers on prod MariaDB | Binary logging on, user without SUPER | Grant `TRIGGER` and set `log_bin_trust_function_creators=1`, or run that migration as an admin (see `docs/environments/`) |

## Livewire and front end

| Symptom | Cause | Fix |
|---|---|---|
| A button "does nothing" | A validation error on a property the view never renders, or error text that is invisible | Add an `@error('prop')` next to the input. The global commit hook (`scripts.blade.php`) toasts errors that are not displayed and scrolls to visible ones. If it toasts, the view is missing an `@error` |
| Error text invisible in the dark theme | The Tayon dark theme sets `span { color: inherit }` (white on dark) | `simplesign.css` forces `.invalid-feedback`, `.text-danger` and the like to `#f1646c !important`. Use those classes, not bare spans |
| Text in fields on the PDF page is white or unreadable | Same `span { color: inherit }`, and dark form controls on the always-white page | Use the existing `.ss-fe-*` / signing classes, which pin dark colors on the page |
| JS in a Livewire view works on first load but not after a step change | **Livewire does not run inline `<script>` that arrives in a re-render** | Move the code into a global helper (`scripts.blade.php`) or `simplesign.js` and reference it from `x-data` (e.g. `ssTurnstile`) |
| Register or "send code" silently fails right after the page loads | The form was submitted before Turnstile returned a token, so the server refused the empty token | Handled by the `ssTurnstile` submit gate: it holds the submit, shows "Checking that you are human…" and resubmits when the token arrives. Keep `<x-bot-protection>` **inside the form and above the submit button** |
| Turnstile shows "The human check could not load" | api.js blocked (network or extension) or a Cloudflare error | The user reloads or tries another network. Check that the keys are set and that `challenges.cloudflare.com` is reachable |
| CSS or JS change not visible | Browser or Cloudflare cache on `?v=…` | Bump `asset_version` in `config/app.php` (then `php artisan config:clear` on dev) |
| SweetAlert confirm never proceeds | The theme's SweetAlert2 build has no `isConfirmed` | Check `r.isConfirmed \|\| r.value === true` (as `ssSigner.finish` does) |
| Phone menu covers the page and will not close | Drawer state classes `active-menu` / `collapsed-menu` | Tapping outside closes it (`layouts/app.blade.php`). Breakpoint 900px |

## Links, hosts and URLs

| Symptom | Cause | Fix |
|---|---|---|
| 403 "Invalid signature" on a download, magic or report link | Signed URLs include the **host**: a link issued on one host fails on another | Serve links on the host they were issued for. `LegacyHostRedirect` never redirects `?signature=` URLs. The user can ask for fresh links from `/verify/{ID}` |
| Canonical or hreflang shows the visitor's host | Building SEO URLs with `url()` | Use `Seo::canonical()` (always `APP_URL`). Navigation uses `url()`/`Seo::url()` so visitors stay on their host |
| A signing link says it is no longer valid | Reminders issue a **new** token and kill the old one. Void and expiry clear all tokens | Use the latest email. The sender can send a reminder |
| `http://` URLs generated behind Cloudflare | Proxy headers | `TRUSTED_PROXIES` (`config/trustedproxy.php`) and `URL::forceScheme('https')` when `APP_URL` is https. Check `APP_URL` |

## Tests

| Symptom | Cause | Fix |
|---|---|---|
| A page test returns 500 ("no such table: promo_slots") | The layout reads promo slots | `use RefreshDatabase;` in the test class |
| A new middleware or test sees 404 for a path that should redirect | Web-group middleware runs after routing | Global behaviour must be `prepend`ed (as `LegacyHostRedirect` is) |
| `SealingTest` skipped | No pyHanko venv or no `/etc/simplesign/dev` keys | Expected on boxes without them. It also needs network access to the TSA |
| Files under `storage/` owned by root after tests | Tests run as root | `chown -R nginx:nginx storage bootstrap/cache` |

## External services

| Symptom | Cause | Fix |
|---|---|---|
| Emails stay `queued` or turn `failed` | Rexset 429/5xx: `SendMailJob` retries with backoff, then gives up | Admin → Email log → Retry. For 429, check the limits of your Rexset mailbox |
| "Tayon is busy" in the CRM panel | Tayon API 429 (120 GET/min, 60 POST/min per key) | Wait (`Retry-After`). Jobs retry automatically |
| Envelope stuck after the last signature | TSA or pyHanko failure: completion is refused without a seal | `FinalizeEnvelopeJob` retries, and `simplesign:finalize-watchdog` (every 10 min) re-queues. Check the logs and the TSA reachability (`SS_TSA_URLS`) |

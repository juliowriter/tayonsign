# Tayon launch: opening TayonSign from Tayon's Apps menu

How a Tayon user lands in TayonSign already signed in and connected: Tayon → Apps → **Doc Sign** → `/tayon/connect?code=`, the server-to-server code exchange, how the user is found, created or linked (confirm once), the automatic connection, the failure page, switches, logs and tests. Read this when you change any part of that flow.

---

## Flow

```
Tayon (Apps → Doc Sign)  ──302──▶  GET /tayon/connect?code=<64>   (throttle tayon-connect: 30/min per IP)
                                    │ code format check (no Tayon call for a malformed code)
                                    │ TayonLaunch::exchange(code)  → POST {TAYON_APP_URL}/api/v1/free-tools/exchange
                                    │                                 Bearer TAYON_LAUNCH_SECRET, 10 s timeout, never retried
                                    ▼
                         TayonLaunchLinker::handle(data)
       signed in as someone else? → logout + invalidate session
       users.tayon_account_uid = uid      → complete() (linked)
       signed in as the user with that email (not linked) → complete() (the session is the proof)
       no user with lower(email)          → create (created_via = tayon, random password, no EmailCheck) → complete()
       email exists, not linked           → session tayon_pending_link → /tayon/link (confirm once)
```

`complete()`: refuses blocked and admin users; sets `tayon_account_uid`; upserts the automatic connection when `integration_key` is not null; `Auth::login(remember: true)`, session regenerate, `last_login_at/ip`; session locale = `users.locale` (a new user gets Tayon's `locale`, a linked user keeps their own); `GuestClaim::claim()`; flash toast "Connected to Tayon as :email."; redirect to the home page in that locale.

Nothing is rendered before the exchange. Every `/tayon/*` response has `Cache-Control: no-store, private` and `Referrer-Policy: no-referrer` (`SecurityHeaders` and `TayonLaunchController::private()`).

## Confirm once (`/tayon/link`, `App\Livewire\Auth\TayonLink`)

An unlinked account with the same email is never taken over: a launch alone is not treated as proof that the person owns that account.

- Session `tayon_pending_link` = `{user_id, data (integration_key encrypted with Crypt), nonce (40), expires_at (+30 min)}`. Without a valid one, `/tayon/link` redirects to `/login`.
- **Password:** `confirmPassword()` uses the login throttle (`login:{ip}|{email}`, 6 failures, 300 s lockout).
- **Email link:** `emailLink()` (3 per 15 min per session) sends `Notifier::tayonLinkConfirm()` (type `tayon_link`) with `URL::temporarySignedRoute('tayon.link.confirm', 30 min, [user, nonce])`. `GET /tayon/link/confirm/{user}/{nonce}` checks the signature, the pending session, the user and the nonce (`hash_equals`), so it only works in the browser session that started the launch. A bad link shows the failure page. The link is removed from `email_log` after delivery (`signature=` rule in `EmailLog::redact`).
- **Cancel:** forgets the pending session; both accounts stay as they were.
- Once linked, the next launch matches by `tayon_account_uid`. A second account can never take a uid that is already linked ("This Tayon login is already linked to another TayonSign account.").

The existing `/sender/magic` link is unrelated and not used here.

## The automatic connection

| Column | Value |
|---|---|
| `tayon_connections.source` | `tayon_launch` (pasted keys: `manual`) |
| `label` / `account_name` | "Tayon (automatic)" / the Tayon email |
| `token` | the exchanged key, `encrypted` cast; replaced on each launch when it changed |
| `tayon_account_uid` | the Tayon login |
| `last_used_at` | `now()` on every launch |

- One row per user (`firstOrNew(source = tayon_launch)`).
- `User::tayonConnection()` is the connection in use everywhere (`TayonPanel`, `Editor` on send): latest `last_used_at`, newest on a tie. A launch touches `last_used_at`, so it is selected right after a launch; a key pasted later becomes the one in use until the next launch.
- Pasting a key in `TayonPanel::connect()` replaces only `manual` rows. "Disconnect" in the panel still removes every connection. Account → Tayon connections lists the automatic one first with an "Automatic (from Tayon)" badge.
- `integration_key = null` (team member without `api.tokens`, or the key switched off in Tayon): the user is signed in, no connection is created, and existing connections are left alone.

## Failure page (`resources/views/tayon/failed.blade.php`)

One friendly page with a "Back to Tayon" link to `TAYON_APP_URL`. It never redirects back to Tayon by itself (that would loop).

| Case | Message |
|---|---|
| malformed / missing code, `404 NOT_FOUND` (unknown, expired, used, other tool) | "This link has expired. Open the tool again from Tayon." |
| `429` | "Too many attempts. Wait a minute and open the tool again from Tayon." |
| `401` (our secret is wrong, logged at **error**), timeout, 5xx | "We could not reach Tayon right now. Please try again in a few minutes." |
| blocked user | the login form's blocked message |
| admin user | "Admin accounts cannot be opened from Tayon. Sign in with your password." |
| bad confirmation link | "This confirmation link has expired or was opened in another browser…" |

## Accounts created by the launch

`users.created_via = tayon`, a random 40-character password (`Str::password(40)`), `email_verified_at` null, no Tayon email validation (Tayon already validated the address). Account → Change password / Delete account show a hint: sign out and use "Forgot password?" to set a real password.

## Code and config

| Concern | Where |
|---|---|
| Exchange interface / HTTP client / test fake | `App\Services\Tayon\TayonLaunch`, `TayonLaunchClient`, `FakeTayonLaunch` (`issue()`, `failWith()`, `reset()`), `TayonLaunchException` (`kind`) |
| Binding | `AppServiceProvider::register()` (`tayon.launch_fake` → fake) |
| Find / create / link / log in | `App\Services\Tayon\TayonLaunchLinker` |
| Routes | `TayonLaunchController@connect`, `@confirm`; `Livewire\Auth\TayonLink` |
| Migration | `2026_11_25_000400_tayon_launch.php` |

| Env var | Config | Value |
|---|---|---|
| `TAYON_APP_URL` | `services.tayon.app_url` | `https://app.tayon.ai` (default) |
| `TAYON_LAUNCH_SECRET` | `services.tayon.launch_secret` | shared secret issued by Tayon; never committed |
| `TAYON_LAUNCH_FAKE` | `services.tayon.launch_fake` | unset (tests only, `phpunit.xml`) |

## Logs

`laravel.log` lines `tayon launch` with `tayon_account_uid`, `user_id` and `outcome` (`created`, `linked`, `linked_signed_in`, `linked_by_password`, `linked_by_email`, `confirm_link`, `confirm_link_emailed`, `confirm_link_refused`, `refused_blocked`, `refused_admin`, `exchange_<kind>`). The code, the key and the secret are never logged.

## Tests

`tests/Feature/TayonLaunchTest.php` (fake exchange): new user created + connected (no email validation) with `no-store` / `no-referrer`; linked user logged in and token replaced, own locale kept; unlinked password user → `/tayon/link` (wrong password no link, right password links); email link links in the same session; email link refused in another session and after a new launch; cancel; used or malformed code → friendly page, no loop, malformed code not sent; null key keeps manual connections; different signed-in user logged out first; blocked and admin refused; a pasted key keeps the automatic connection.

Manual check: `curl -sI "https://sign.example.com/tayon/connect?code=bogus"` → 200 with both headers.

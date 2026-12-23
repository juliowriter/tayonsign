# Abuse protection

Everything that stops bots and phishers from using TayonSign to mail people: Turnstile and the once-per-session human check, form heuristics, `AbuseGuard` rules and thresholds, held envelopes, rate limiters, abuse reports, suppressions and sender flags. There is **no document quota** anywhere; limits target bursts and phishing shapes.

---

## Human check (Turnstile)

| Piece | File | Behavior |
|---|---|---|
| Server verify | `app/Support/Turnstile.php` | `enabled()` only when both `TURNSTILE_SITE_KEY` and `TURNSTILE_SECRET_KEY` are set (otherwise every check passes). `verify($token, $action)` posts to `challenges.cloudflare.com/turnstile/v0/siteverify` (10 s timeout), rejects empty tokens or > 2048 chars, rejects an `action` mismatch. **Fail-open**: if Cloudflare is unreachable it logs a warning and returns true |
| Session memory | `app/Support/HumanCheck.php` | `markHuman()` stores `ss_human_until` in the session for `TTL_MINUTES` = **180**. `isHuman()` is true for any signed-in user or while that is in the future. `required()` = Turnstile enabled and not human |
| Livewire forms | `app/Livewire/Concerns/ProtectsForm.php` | `mountProtectsForm()` (Livewire trait hook) stamps `renderedAt` on mount; `passesBotCheck($action, $errorField)`: honeypot `website` must be empty, at least **2 s** between render (`#[Locked] renderedAt`) and submit (0 in tests); then skip Turnstile if `isHuman()`; else verify the token, on failure dispatch `turnstile-reset`. On success clears the token and calls `markHuman()` (the widget then disappears; it is not reset, which would re-run the challenge). Blocks are logged as `bot-check: blocked` (`honeypot` / `too_fast`) |
| Guest uploads | `UploadController::create` + `HumanCheck::looksScripted()` | Guests (not signed in) whose request looks scripted are refused with **403** "Please upload from a web browser." and logged as `bot-check: blocked` (`upload`, `scripted`). Scripted = empty or < 20-char User-Agent, a library/script UA (`curl`, `wget`, `python-requests`, `go-http-client`, `axios`, `headlesschrome`, `phantomjs`, …) or no `Accept-Language` header. Real browsers always pass; Turnstile itself only runs later, when the guest verifies their email or sends |
| Widget | `resources/views/components/bot-protection.blade.php` | `<x-bot-protection action="…">`: honeypot input + Turnstile div (only when `HumanCheck::required()`), `wire:ignore`, Alpine `ssTurnstile(...)` |
| JS gate | `resources/views/layouts/partials/scripts.blade.php` | `ssLoadTurnstile()` loads Cloudflare's script only when a widget exists. `ssTurnstile()` registers a capture-phase `submit` listener on `window`: a submit before the token arrives is **held** (prevented), a "Checking that you are human…" note shows, and the form is re-submitted automatically (`requestSubmit`) when the token arrives. If the widget fails, it shows "The human check could not load…" |

Forms with the check (action names): `login`, `register`, `forgot`, `sender_code` (guest sender email code, Editor), `send` (guests only, Editor), `manage_link` (Documents page "email me a link"), abuse report (`/report/{recipient}`, plain form with `cf-turnstile-response`, checked in `PublicController::report`).
**Never on signing** (`/s/{token}`). `ResetPassword` has no bot check (its link token is the proof).

## Safety net for silent failures
Also in `scripts.blade.php`: a Livewire `commit` hook. After an action (a method call, not a property update) returns validation errors, it scrolls the first visible error into view, and toasts any error the page does not display (7 s). A failed request toasts "Connection problem…".

## AbuseGuard (`app/Services/AbuseGuard.php`)
`EnvelopeService::send()` calls `reviewReason($envelope)` after recording `envelope_sent`. A non-null reason → status `held`, `held_reason` stored, audit `held_for_review` (actor `system`), sender notified (`Notifier::held`); nobody is emailed until an admin releases it.

Checks, in order (senders with `sender_flags.status = trusted` skip all of them):

| # | Rule | Threshold (config `simplesign.velocity`) | Reason text |
|---|---|---|---|
| 1 | Distinct recipient emails of this sender in the last **hour**, past sent envelopes + this one | guest 20 · account 100 · Tayon-connected 300 (`SS_GUEST_RCPT_HOUR`, `SS_USER_RCPT_HOUR`, `SS_TAYON_RCPT_HOUR`) | `velocity: more than N distinct recipients per hour (tier)` |
| 2 | Same, last **day** | guest 60 · account 500 · Tayon 2000 (`SS_*_RCPT_DAY`) | `… per day (tier)` |
| 3 | Same PDF (any document `sha256`) sent to distinct recipients in 24 h, across all senders | > 40 (`SS_SAME_DOC_DAY`) | `same document mass-sent to many recipients in 24h` |
| 4 | Links in title + message | > 3 (`max_links`) | `too many links in the message` |
| 5 | A link host in the shortener list | `bit.ly, tinyurl.com, t.co, goo.gl, is.gd, ow.ly, buff.ly, rebrand.ly, cutt.ly, shorturl.at, tiny.cc, rb.gy` | `link shortener in the message (host)` |
| 6 | A link to a raw IP address | any | `raw IP address link in the message` |
| 7 | Phishing wording (case-insensitive) | `password, passcode, bank account, routing number, wire transfer, gift card, crypto, bitcoin, verify your account, account suspended, social security` | `phishing-like wording in the message` |

Tier: `tayon` when `tayon_connection_id` is set, else `user` when `user_id`, else `guest`. The sender is identified by `user_id` for accounts and by `sender_email` for guests.

Admin handling (Admin → Abuse queue / envelope page): **Release** (`EnvelopeService::release`, audit `released`, routing starts), **Void**, or flag the sender `blocked` / `trusted` / none (`Admin\EnvelopeShow::flagSender`; blocking also blocks the sender's account). See [../admin/INDEX.md](../admin/INDEX.md).

## Blocks before sending
- `SenderFlag::isBlocked(email)` refuses the guest sender code (`requestSenderCode`) and the send (`Editor::send`); a blocked account cannot send either.
- Email validation (`App\Support\EmailCheck`, Tayon validator) rejects bad, disposable and typo addresses for senders, recipients and registrations; its own limiter allows **60 fresh lookups/min per IP** (cached verdicts do not count), above that it fails open. See [../email/INDEX.md](../email/INDEX.md).

## Rate limiters
Named limiters in `AppServiceProvider::boot()` (`$who` = `u{id}` when signed in, else `ip{ip}`):

| Limiter | Limits | Applied to |
|---|---|---|
| `uploads` | 60/min per `$who` + 600/hour per IP | `POST /envelopes`, `POST /e/{envelope}/documents` |
| `files` | 240/min per `$who` | owner document/download routes, `/d/{recipient}/{file}` |
| `sign` | 120/min per IP | `/s/{token}` and its document/download routes |
| `verify` | 30/min + 1000/day per IP | `/verify/{id}`, `POST /verify`, `POST /verify/{id}/copy` |
| `public-forms` | 10/min + 60/hour per IP | `/report/*`, `/unsubscribe/*` |

In-component counters (`RateLimiter::hit`):

| Key | Limit | Where |
|---|---|---|
| `login:{ip}|{email}` | 6 failed attempts / 5 min (cleared on success) | `Auth\Login` |
| `register:{ip}` | 5 / hour | `Auth\Register` |
| `forgot:{ip}` | 5 / hour | `Auth\ForgotPassword` |
| `reset:{ip}` | 10 / hour | `Auth\ResetPassword` |
| `email-change:{user id}` | 3 codes / hour | `Account\Profile` (email change) |
| `sender-code:{ip}` + `sender-code:{email}` | 8 / hour per IP, 4 / 15 min per email | `Editor::requestSenderCode` |
| `manage-link:{ip}` | 5 / hour (silently ignored above) | `Envelopes\Index::sendLink` |
| `sign-otp:{recipient_id}` | 5 codes / hour | `Sign\Session::sendOtp` |
| `verify-copy:{ip}` | 5 / hour | `VerifyController::requestCopy` |
| `emailcheck:{ip}` | 60 fresh validations / min | `EmailCheck::check` |

## Reports, opt-outs and suppressions
Every invitation, reminder and cc notice contains signed links to **Report abuse** and **Stop emails from this sender**.

- **Report** (`PublicController::report`, Turnstile): reasons `spam | phishing | fraud | unknown_sender | other`, details ≤ 2000. Creates `abuse_reports` (status `open`), audit `abuse_reported`, and a suppression for that recipient + sender. `phishing` or `fraud` on a `sent` envelope → status `held` (`held_reason = reported as … by a recipient`) + audit `held_for_review`: the signing links stop working until an admin acts.
- **Unsubscribe** (`PublicController::unsubscribe`): suppression for this sender, or for every sender when `all` is checked (`sender_email = NULL`).
- **Effect:** `Notifier::queue()` with `suppressible: true` (invite, reminder, cc notice) checks `Suppression::blocks($to, ownerEmail)`; a match logs the email as `suppressed` and does not send. Transactional emails (codes, completion, decline/void notices) are not suppressible.

## Tables
`abuse_reports`, `suppressions` (unique `recipient_email + sender_email`, NULL sender = all), `sender_flags` (unique `email`, `blocked | trusted`, `reason`, `admin_id`), `admin_actions`. Full columns in [../database/INDEX.md](../database/INDEX.md).

## Tuning
Velocity thresholds are env-configurable (`SS_*` above), then `php artisan config:cache` on prod. Trust a legitimate high-volume sender with a `trusted` flag rather than raising global limits.

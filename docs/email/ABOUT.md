# How email works in TayonSign

How every email moves from the code to the inbox: `Notifier` → `email_log` → `SendMailJob` (queue `mail`) → `RexsetMailer` → Rexset API. Read this before adding or changing any email.

---

## Pipeline

```
caller (EnvelopeService, Lifecycle, Livewire component, controller, job)
  └─ App\Services\Notifier::<method>()          builds subject + data, picks locale
       └─ Notifier::queue()                       renders view emails.message, inserts email_log (status queued)
            ├─ suppressible && Suppression::blocks() → status 'suppressed', nothing sent
            └─ SendMailJob::dispatch($log->id)     queue 'mail' (worker: queue:work --queue=mail,pdf,default)
                 └─ RexsetMailer::deliver()        POST send.rexset.com/send.php, one recipient
                      └─ email_log: sent (body replaced by EmailLog::redact) | failed (+ error, attempts)
```

Every email follows this path, including the password reset (`Notifier::passwordReset`, type `password_reset`).

## What the log keeps
- `email_log.html` is stored **encrypted** (`encrypted` cast, `APP_KEY`), so a queued or failed row (still holding live links for a retry) is unreadable from a DB dump alone.
- Once delivered, `SendMailJob` replaces the body with `EmailLog::redact($html, $type)`: every URL containing `/s/{token}`, `/reset-password/` or `signature=` becomes `#link-removed-after-delivery`, and for the one-time-code types (`EmailLog::CODE_TYPES` = `sender_code`, `recipient_code`, `email_change_code`) the whole body becomes "[one-time code removed after delivery]". The log therefore never holds a working credential after delivery.
- Rows written before this change were converted by migration `2026_11_25_000300_encrypt_and_redact_email_log` (sent/suppressed rows redacted, every row encrypted).

## Building blocks

| Piece | File | Role |
|---|---|---|
| `Notifier` | `app/Services/Notifier.php` | The only place that composes emails. One public method per message (see [MESSAGES.md](MESSAGES.md)) |
| `Notifier::queue()` | same | Lower-cases `to`, renders HTML, creates the `email_log` row, checks suppressions, dispatches the job |
| `Notifier::as()` | same | Runs a closure with `App::setLocale($envelope->locale ?: 'en')`, then restores the previous locale |
| `Notifier::toOwner()` | same | Shortcut: email the envelope owner (`$e->ownerEmail()`, name `$e->senderLabel()`) in the envelope locale |
| `Notifier::participantLink()` | same | 7-day temporary signed route `files.participant` (`/d/{recipient uuid}/{final|certificate}`) |
| `Notifier::linkNote()` | same | Footer note: download links expire after `links.download_ttl_days`, fresh link from the verify page |
| `Notifier::maskEmail()` | same | `jo••••@example.com`; used in audit payloads (never the full address) |
| `SendMailJob` | `app/Jobs/SendMailJob.php` | Delivers one `email_log` row; retries; sets status |
| `RexsetMailer` | `app/Services/RexsetMailer.php` | HTTP client for the Rexset API (see [REXSET.md](REXSET.md)) |
| `EmailLog` model | `app/Models/EmailLog.php` | Table `email_log`; `html` is `$hidden` and `encrypted`; `envelope()` relation; `redact()`, `CODE_TYPES` |
| Layout | `resources/views/emails/message.blade.php` | Single HTML layout for every email (password reset included) |

## Sender identity

| Header | Value |
|---|---|
| From address | `config('services.rexset.from')` = `MAIL_FROM_ADDRESS`, default `sign-notifications@tayon.app` |
| From name, envelope emails to other people | `SendMailJob`: `mb_substr($envelope->senderLabel(), 0, 60).' via TayonSign'` (e.g. "Maria Silva via TayonSign"), for rows with an `envelope_id` whose `to_email` is **not** the owner's email |
| From name, owner's own notices | `MAIL_FROM_NAME` (`TayonSign by Tayon`): mail to `$e->ownerEmail()` never says "‹Owner› via TayonSign" |
| From name, other emails | `config('services.rexset.from_name')` = `MAIL_FROM_NAME`, default `TayonSign by Tayon` (sender code, manage link, export ready, password reset, email-change code) |
| Reply-To | Owner email (`$e->ownerEmail()`) only on `invite`, `reminder` and `cc_notice`; no Reply-To elsewhere |

`Envelope::senderLabel()` = `sender_name` → owner account name → `sender_email`. `Envelope::ownerEmail()` = account email or guest `sender_email`.

## Content rules

- **Links only, never attachments.** Rexset has a 10 MB cap and no attachments; documents travel as signed, expiring links.
- **One recipient per email.** Each recipient gets their own row and their own personal link.
- All text goes through `__()`; the subject and body are rendered in the locale chosen by `as()` (envelope locale) or, for non-envelope mail, the locale of the current request.
- The layout data keys: `heading`, `lines[]`, `quote` + `quote_by` (sender message / decline or void reason, escaped with `nl2br(e())`), `code` (6-digit OTP), `button` `[label, url]`, `button2`, `verify` (Envelope: prints the verification ID + verify URL), `note`, `report` (Recipient: switches the footer).
- Brand: indigo `#6366f1` header chip "✍ TayonSign · by Tayon", 560 px card, inline styles only.

## Footers

| Footer | When | Content |
|---|---|---|
| Recipient footer | `report` set: `invite`, `reminder`, `cc_notice` | "You received this because ‹sender› sent you a document through TayonSign… never asks for passwords or payment details" + **Report abuse** (`URL::signedRoute('report.show', uuid)`) · **Stop emails from this sender** (`URL::signedRoute('unsubscribe.show', uuid)`) |
| Default footer | everything else | "TayonSign · ‹host› · A free tool by Tayon" (host from `url('/')`, so it follows the request host; queued from CLI it is `APP_URL`) |

Report/unsubscribe links are permanent signed URLs (no expiry). Effects: [SUPPRESSIONS.md](SUPPRESSIONS.md).

## Statuses in `email_log`

| Status | Set by | Meaning |
|---|---|---|
| `queued` | `Notifier::queue()`; Admin retry | Waiting for / being retried by `SendMailJob` |
| `sent` | `SendMailJob` | Rexset accepted it (`sent_at` set) |
| `failed` | `SendMailJob` (permanent error or last try), `SendMailJob::failed()` | Not delivered; `error` holds ≤400 chars of the reason |
| `suppressed` | `Notifier::queue()` | Recipient opted out of this sender (or all senders); never sent |

Columns: `envelope_id`, `recipient_id`, `type` (Notifier type, e.g. `invite`), `to_email`, `to_name` (≤120), `reply_to`, `subject` (≤255), `html` (mediumText, full rendered email), `status`, `attempts`, `error` (≤500), `sent_at`, timestamps. Admin → Email log lists and retries them ([../admin/PAGES.md](../admin/PAGES.md)).

## Audit events written by email methods

`invitation_sent` / `reminder_sent`, `cc_notified`, `copy_link_sent`, `completion_emailed`, `retention_notice` (all actor `system`, recipient address masked). The signer OTP's `otp_sent` event is written by `Sign\Session::sendOtp`, not by Notifier.

## Adding an email

1. Add a public method to `Notifier` that calls `queue()` (wrap it in `as($e, …)` when it belongs to an envelope) with a short `type` string (≤32 chars).
2. Use only the layout keys above; put every string through `__()` and add the keys to `lang/pt_BR.json` and `lang/es.json`.
3. Pass `suppressible: true` only for messages a recipient can opt out of (requests from a sender), and `report` in the data to show the abuse footer.
4. Add it to [MESSAGES.md](MESSAGES.md).

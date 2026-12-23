# Email

Every email TayonSign sends, how it is delivered through Rexset, how addresses are validated, and how recipients opt out or report abuse.

## Documents

| Document | Description |
|----------|-------------|
| [ABOUT.md](ABOUT.md) | Mail pipeline Notifier → `email_log` → `SendMailJob` → `RexsetMailer`; From/Reply-To rules ("‹sender› via TayonSign" except to the owner), encrypted log and redaction after delivery, layout data keys, footers, `email_log` statuses, how to add an email |
| [MESSAGES.md](MESSAGES.md) | Catalogue of every email: Notifier method, `email_log.type`, trigger/caller, recipient, subject, links, locale, which are suppressible |
| [REXSET.md](REXSET.md) | Rexset API request/response, error → retry mapping, `SendMailJob` tries/backoff, manual retry, changing the sender, troubleshooting |
| [VALIDATION.md](VALIDATION.md) | `EmailCheck::check`, Tayon validator (`/api/validate-email`), fake validator rules, cache TTLs, fail-open, where it is enforced, user messages, `email_checks` schema |
| [SUPPRESSIONS.md](SUPPRESSIONS.md) | Signed unsubscribe and report-abuse pages: routes, form fields, `suppressions` / `abuse_reports` tables, phishing/fraud reports holding the envelope |

## Quick Reference

- From: `sign-notifications@tayon.app` (`MAIL_FROM_ADDRESS`); envelope mail to others: From name "‹sender label› via TayonSign"; the owner's notices and all other mail: "TayonSign by Tayon".
- `email_log.html` is encrypted and, once delivered, redacted (no working links or codes).
- Queue `mail`, 6 tries, backoff 30 s / 2 / 10 / 30 / 60 min; Admin → Email log → Retry for `failed` rows.
- A 429 from Rexset means the mailbox reached its hourly or daily limit: the job retries, then Retry in Admin → Email log.
- Validator cache: valid 30 days, bad 7 days, fail-open 1 hour; `TAYON_VALIDATE_EMAIL_FAKE=true` uses the local fake.
- Every email, password reset included, is queued and logged; `email_log.html` is encrypted and redacted after delivery.

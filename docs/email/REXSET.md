# Rexset delivery

How `RexsetMailer` and `SendMailJob` talk to the Rexset email API, and how retries work. Reference it when mail is not arriving or you want another provider.

---

## Configuration (`config/services.php` → `rexset`)

| Key | Env | Default | Notes |
|---|---|---|---|
| `url` | `REXSET_EMAIL_API_URL` | `https://send.rexset.com/send.php` | `/send.php` is appended if the URL does not end in `.php` |
| `key` | `REXSET_EMAIL_API_KEY` | — | Sent as `X-API-Key`. Missing → nothing sent, `failed` with "REXSET_EMAIL_API_KEY missing", no retry |
| `from` | `MAIL_FROM_ADDRESS` | `sign-notifications@tayon.app` | Must be a mailbox that exists on the Rexset server |
| `from_name` | `MAIL_FROM_NAME` | `TayonSign by Tayon` | Overridden per email by `SendMailJob` for envelope mail to people other than the owner ("‹sender› via TayonSign") |

Laravel's own mailer (`config/mail.php`) is not used for anything.

## API call (`RexsetMailer::deliver`)

```http
POST https://send.rexset.com/send.php
X-API-Key: <REXSET_EMAIL_API_KEY>
Accept: application/json
Content-Type: application/json

{"from":"sign-notifications@tayon.app","from_name":"Maria Silva via TayonSign",
 "to":"signer@example.com","to_name":"Ana","reply_to":"maria@example.com",
 "subject":"…","body":"<!DOCTYPE html>…","is_html":true}
```

- Null/empty fields are dropped (`array_filter`). One recipient per call, HTML only, **no attachments** (10 MB request cap).
- Timeout 20 s.
- Returns `{ok, status, error, retry}`:

| Response | `ok` | `retry` | Logged |
|---|---|---|---|
| 2xx | true | — | — |
| 429 (mailbox hourly/daily limit) | false | **true** | `Rexset send failed` warning + body (≤400 chars) |
| 5xx | false | **true** | same |
| other 4xx (validation, unknown sender, IP not allowed) | false | false | same |
| exception (DNS, timeout, TLS) | false | **true** | `Rexset send error` |

`deliver()` is the only public method; every email (password reset included) reaches it through `SendMailJob`.

## Queue job (`SendMailJob`)

| Property | Value |
|---|---|
| Queue | `mail` (worker `simplesign-queue`: `queue:work --queue=mail,pdf,default`) |
| `$tries` | 6 |
| `backoff()` | 30 s, 2 min, 10 min, 30 min, 60 min (≈1 h 42 min from first try to last) |
| Idempotency | Skips rows already `sent`; does nothing if the row is gone |

`handle()`: builds the From name, calls `deliver()`, increments `attempts`. Success → `sent` + `sent_at`, and `html` replaced by `EmailLog::redact()`. Failure → stores `error`; if `retry` and attempts remain it throws (Laravel re-queues with the backoff), otherwise `failed`. `failed()` (after the last throw) marks a still-`queued` row `failed` with the exception message.

**Manual retry:** Admin → Email log → **Retry** on a `failed` row sets it back to `queued` and dispatches a new job (`Admin\Emails::retry`).

## Changing the sender address

1. Make sure the new address is a mailbox your Rexset key may send from.
2. Set `MAIL_FROM_ADDRESS`, then `php artisan config:cache` and restart the queue worker.
3. The sealing certificate carries a contact email (`SEAL_CONTACT` in `ops/seal/init-ca.sh`): reissue the seal certificate if it must match.
4. Send a test email.

## Using another provider
Replace the body of `deliver()` and keep its return shape: `ok`, `status`, `error` and `retry` are all that `SendMailJob` uses.

## Troubleshooting

| Symptom | Check |
|---|---|
| Rows stay `queued` | Worker running? `supervisorctl status simplesign-queue`; Admin → System health "Queue: pending jobs" |
| `failed` with 429 | The mailbox reached its hourly or daily limit; wait or raise it at Rexset, then Retry |
| `failed` with 401/403 | API key wrong, or your server's IP is not allowed by Rexset |
| `sent` but not received | The provider's logs and the recipient's spam folder; new sender addresses start with low reputation |
| Many `suppressed` | Recipients opted out ([SUPPRESSIONS.md](SUPPRESSIONS.md)) |

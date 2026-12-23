# Unsubscribe and abuse reports

The two public pages linked from every signing-request email ("Stop emails from this sender" and "Report abuse"), the `suppressions` and `abuse_reports` tables, and exactly what each action changes.

---

## Routes (`routes/web.php`)

All four require a valid Laravel **signature** (`signed` middleware) and `throttle:public-forms`. The links are permanent signed URLs built in `emails/message.blade.php` with the recipient's `uuid`; the forms post back to `request()->fullUrl()` so the signature is kept.

| Method | Path | Name | Controller |
|---|---|---|---|
| GET | `/unsubscribe/{recipient}` | `unsubscribe.show` | `PublicController::unsubscribeForm` → view `public/unsubscribe` |
| POST | `/unsubscribe/{recipient}` | `unsubscribe.store` | `PublicController::unsubscribe` |
| GET | `/report/{recipient}` | `report.show` | `PublicController::reportForm` → view `public/report` |
| POST | `/report/{recipient}` | `report.store` | `PublicController::report` |

Unknown recipient uuid → 404. After a POST the page reloads with `session('done')` and shows a confirmation.

## Unsubscribe

Form: one optional checkbox `all` ("Block requests from every TayonSign sender").

Effect (`unsubscribe`): `Suppression::firstOrCreate(['recipient_email' => lower(recipient email), 'sender_email' => all ? null : lower(envelope owner email)])`.

- `sender_email = null` blocks **every** sender.
- `Suppression::blocks($recipient, $sender)` is checked in `Notifier::queue()` only for suppressible messages: `invite`, `reminder`, `cc_notice`. Those rows are written to `email_log` with status `suppressed` and never sent.
- Codes, completion copies, copy links, decline/void and retention notices are still delivered (the recipient already took part).
- No audit event.

**Undo:** when the recipient is already opted out (just now, or on a later visit of the same signed link), the page shows "Changed your mind? Receive them again". It posts `undo=1` to the same URL, which deletes that recipient's suppression for this sender **and** their every-sender suppression, then shows "Done. You will receive signing requests from this sender again."
Test: `EnvelopeFlowTest::test_unsubscribe_can_be_undone`.

## Report abuse

Form: `reason` (required, one of `spam`, `phishing`, `fraud`, `unknown_sender`, `other`), `details` (optional, ≤2000), plus a Cloudflare Turnstile widget (action `report`) when Turnstile is configured. `Turnstile::verify()` returns true when Turnstile is not configured.

Effects (`report`):

1. `AbuseReport` row: `envelope_id`, `recipient_id`, `reporter_email`, `reason`, `details`, `ip`, `status = open`.
2. Audit event `abuse_reported` `{reason}` with the recipient as actor.
3. A **sender-specific suppression** for the reporter (they never hear from this sender again).
4. If `reason` is `phishing` or `fraud` **and** the envelope is `sent`: status → `held`, `held_reason = "reported as ‹reason› by a recipient"`, audit `held_for_review` `{reason: "abuse report"}`. Held envelopes cannot be signed until an admin releases or voids them.

Review happens in Admin → Abuse queue and the admin envelope page ([../admin/PAGES.md](../admin/PAGES.md)): resolve the report (`no_action` / `actioned`), release or void the envelope, block or trust the sender.

## Tables

`suppressions`

| Column | Type | Notes |
|---|---|---|
| `recipient_email` | varchar(190) | lower-case |
| `sender_email` | varchar(190) null | owner email; null = all senders |
| `created_at` | timestamp | no `updated_at` (`UPDATED_AT = null`) |
| unique | (`recipient_email`, `sender_email`) | |

`abuse_reports`

| Column | Type | Notes |
|---|---|---|
| `envelope_id`, `recipient_id` | fk (no constraint) | |
| `reporter_email` | varchar(190) null | |
| `reason` | varchar(32) | `spam`, `phishing`, `fraud`, `unknown_sender`, `other` |
| `details` | text null | |
| `ip` | varchar(45) null | |
| `status` | varchar(10) | `open` \| `resolved` |
| `resolved_by`, `resolution` (varchar 32), `resolved_at` | | set by `Admin\Abuse::resolve` |

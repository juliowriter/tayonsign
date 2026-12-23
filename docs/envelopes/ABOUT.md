# Envelopes: Concept and State Machine

What an envelope is, its statuses, every transition and the method that performs it, and the recipient statuses inside it. Read this first for any work on sending, signing or envelope status.

---

## Concept

An **envelope** (`App\Models\Envelope`) is one signing request. It holds:
- 1–5 **documents**: normalized PDFs, merged into one signed PDF at completion;
- 1–25 **recipients**: `signer`, or `cc` (gets a copy);
- **fields** placed on the pages, each owned by one signer;
- its settings: message, routing (`parallel` or `sequential`), expiry and reminders.

It is owned by an account (`user_id`) or by a guest browser (`guest_token`), or by a guest's verified `sender_email` (see `docs/accounts/`). Every change writes an event to the envelope's hash-chained audit trail (`AuditLog::record`, see `docs/evidence/`).

`App\Services\EnvelopeService` is the state machine. All status changes go through it, except completion (`FinalizeEnvelopeJob`) and deletion and purge (`Lifecycle`).

## Envelope statuses

| Status | Meaning | Label (`statusLabel()`) |
|---|---|---|
| `draft` | being prepared in the editor; documents, recipients and fields can change | Draft |
| `held` | sent, but `AbuseGuard` held it for an admin review; nobody has been emailed | Under review |
| `sent` | out for signature (`isOpen()`) | Out for signature |
| `completed` | everyone signed; sealed PDF and certificate stored | Completed |
| `declined` | a signer declined (closed) | Declined |
| `voided` | the sender or an admin cancelled it (closed) | Voided |
| `expired` | `expires_at` passed before completion (closed) | Expired |

`Envelope::CLOSED = [declined, voided, expired]`. A **purge** (`purged_at` set) can happen in any status. It removes the files but keeps the row, the hashes and the audit trail as a tombstone.

## Transitions

```
draft ──send()──► sent ──(all signed) FinalizeEnvelopeJob──► completed
   │                │ ├─decline()──► declined
   │                │ ├─void()─────► voided
   │                │ └─expire()───► expired
   └─send()+AbuseGuard──► held ──release()──► sent
                          └─void()──► voided
```

| From → To | Method | Trigger | Side effects |
|---|---|---|---|
| (new) → draft | `EnvelopeService::createDraft($title)` | first upload (`UploadController::create`), or `Templates::use` | owner filled; an account's name and email copied and marked verified; a guest's verified email (cookie) copied; reminder defaults from config; audit `envelope_created` |
| draft → sent / held | `EnvelopeService::send($e)` | Editor **Send for signature** | `verification_id` assigned, `sent_at`, `expires_at`; audit `envelope_sent` (full snapshot); then `AbuseGuard::reviewReason()` decides held or routing. See [SENDING.md](SENDING.md) |
| held → sent | `EnvelopeService::release($e)` | Admin → Abuse queue → Release | audit `released` (actor `administrator #‹id›`); `Notifier::released`; `startRouting` |
| sent → completed | `FinalizeEnvelopeJob` (queue `pdf`) | dispatched by `finishSigning` when every signer has signed; re-dispatched by `simplesign:finalize-watchdog` | stamping, certificate, PAdES seal and TSA timestamp, vault read-back check; then `status=completed`, `completed_at`, `final_*`, `certificate_*`, `seal_info`; audit `completed` (+ `sealed`); `Notifier::completed`; `PushToTayonJob` if connected. See `docs/evidence/` |
| sent → declined | `EnvelopeService::decline($r, $reason)` | a signer declines on the signing page | recipient `declined` + reason; `closed_at`; audit `declined`; `Notifier::declined` to everyone |
| sent / held → voided | `EnvelopeService::void($e, $reason)` | owner on the envelope page; admin; `Lifecycle::requestDeletion` of an open envelope | `voided_at`, `closed_at`, `void_reason`; **all `token_hash` nulled**, so every link dies; audit `voided` (actor `admin` when an admin who is not the owner does it); `Notifier::voided` |
| sent → expired | `EnvelopeService::expire($e)` | `simplesign:expire` (every 15 min) once `expires_at < now()` | `closed_at`; all tokens nulled; audit `expired` (system); `Notifier::expired` to the owner |
| any → purged | `Lifecycle::purge($e, $why)` | retention, owner deletion, discarding a draft | vault dir deleted; `purged_at`; `final_path`, `certificate_path` and `documents.path` nulled; audit `purged`. See [LIFECYCLE.md](LIFECYCLE.md) |

All transition methods are idempotent guards: `void` only acts on sent or held, `expire` and `decline` only on sent, and `release` only on held. Every draft-only mutation calls `assertDraft()`, which throws "This document was already sent and cannot be changed."

## Recipient statuses

| Status | Set by |
|---|---|
| `pending` | created by the editor; a signer waiting for their turn |
| `sent` | `inviteNext()`: token issued, invitation emailed |
| `viewed` | `recordView()`: first open of the signing page (`viewed_at`) |
| `signed` | `finishSigning()`: `signed_at`, `sign_ip`, `sign_user_agent` |
| `declined` | `decline()` |
| `cc` | `startRouting()`: copy recipients are notified when the envelope goes out |

Signing milestones in between are `otp_verified_at`, `consented_at` + `disclosure_id`, and the adopted `signatures` (see `docs/signing/`).

## Signing-link tokens

- `Recipient::issueToken()` creates a random 48-character token and stores only its SHA-256.
- A new token is issued by the first invitation, every reminder (manual or automatic) and the owner's **Sign now**. The previous link stops working.
- `void` and `expire` null every token.
- After signing, the token is kept, so the signer's page can still offer downloads for `links.download_ttl_days` (7) after completion.

## Code map

| Concern | Where |
|---|---|
| State machine and signing actions | `app/Services/EnvelopeService.php` |
| Upload endpoints | `app/Http/Controllers/UploadController.php` ([UPLOAD.md](UPLOAD.md)) |
| Editor | `app/Livewire/Envelopes/Editor.php` + `resources/views/livewire/envelopes/editor.blade.php` ([EDITOR.md](EDITOR.md)) |
| List and detail pages | `Envelopes\Index`, `Envelopes\Show` ([MANAGEMENT.md](MANAGEMENT.md)) |
| Templates | `app/Services/Templates.php`, `Templates\Index` ([TEMPLATES.md](TEMPLATES.md)) |
| Scheduled housekeeping | `app/Services/Lifecycle.php` ([LIFECYCLE.md](LIFECYCLE.md)) |
| Limits | `config/simplesign.php` → `uploads`, `envelope`, `links`, `retention` |
| Tests | `tests/Feature/EnvelopeFlowTest.php`, `SenderSignsTest.php`, `TemplatesAndTayonTest.php` |

# Managing Envelopes: List and Detail Pages

The sender's "My documents" list (`Envelopes\Index`, `/documents`) and the envelope page (`Envelopes\Show`, `/e/{uuid}`). It covers tabs, search, the guest manage link, and the actions: remind, void, delete and cancel deletion, sign now, retry the Tayon save, save as template, plus downloads and the audit display. Reference it when changing what senders see or can do after sending.

---

## `/documents`: `App\Livewire\Envelopes\Index` (route `envelopes.index`)

**Query:** `Envelope::ownedByVisitor()`, not purged, and either not delete-requested or completed. A completed envelope with a pending deletion stays visible with "Deletion scheduled". Results are ordered by `updated_at` desc and paginated 20 per page (Bootstrap theme).

| Property | Notes |
|---|---|
| `tab` | `#[Url(except: 'all')]`: `all`, `drafts` (draft), `sent` (sent + held), `completed`, or `closed` (`Envelope::CLOSED`). Each tab shows its count |
| `q` | `#[Url]`, debounced 400 ms. Matches a title LIKE, an exact `verification_id` (uppercased), or a recipient email or name LIKE. LIKE wildcards are escaped |
| `email`, `linkSent` | guest manage-link form |

Changing `tab` or `q` resets pagination (`updatingTab`, `updatingQ`).

Each row shows:
- the title, linking to the editor for drafts and to the detail page otherwise;
- the verification ID;
- the status badge;
- "**Your turn to sign**" when the visitor's email is an invited signer;
- ":a of :b signed";
- up to 5 recipient avatars.

**Guest-only box** (`@guest`):
- When a verified email cookie exists, it shows the email and **Forget this email** (`forgetEmail()` → `Visitor::forgetVerifiedEmail()`).
- Otherwise it shows "Get a link to my documents". `sendLink(Notifier)` does:
  - Turnstile (`manage_link`);
  - `EmailCheck`;
  - at most 5 links per hour per IP (`manage-link:{ip}`);
  - emails `Notifier::manageLink` only if a guest envelope with that `sender_email` exists;
  - always shows "link sent", so addresses cannot be probed.

  The link (`/sender/magic`, signed, `links.manage_ttl_days` = 7) is handled by `PublicController::magic`, which sets the verified-email cookie (`docs/accounts/`).
- A "Create a free account" prompt.

## `/e/{uuid}`: `App\Livewire\Envelopes\Show` (route `envelopes.show`)

- `mount`: **404** unless `isOwnedByVisitor()`. A non-purged draft redirects to the editor.
- The page polls every 10 s (`wire:poll.10s`) while the envelope is open or finalizing.
- `finalizing` = open, and every signer has signed (sealing in progress).

**Sections of the view** (`resources/views/livewire/envelopes/show.blade.php`):
- **Header:** title, status, verification ID. When completed and not purged: **Signed PDF** and **Certificate** buttons (`envelopes.download` with `final` or `certificate`).
- **"Your turn" box** when the owner is also a signer (`me`). It shows **Sign now**, or "waiting for :names" while earlier signers in a sequential envelope haven't signed.
- **Banners:** open with pending signers, held ("under review"), finalizing, deletion scheduled (**Keep it** → `cancelDelete`), purged (tombstone notice).
- **Recipients:** status, signed time (UTC), access-code badge, decline reason. **Remind** appears for signers in `sent` or `viewed`. Also "Expires on …".
- **Activity:** every audit event rendered by `App\Support\AuditText` (`label`, `detail`), with IP, plus the chain check (`AuditLog::verify` → intact or broken) and **Download the full audit trail (JSON)** (`envelopes.download/audit`).
- **Documents:** name, pages, the first 24 characters of the SHA-256, and an open link (`envelopes.document`) while the file exists.
- **Verification** (completed): the verify URL with a copy button, completion time, `final_sha256`, the trusted timestamp (`seal_info.timestamp`) and the Tayon CRM save status (saved to n contacts, failed with **Retry**, or saving…).
- **Void** (sent or held): a reason textarea and confirmation.
- **Save as template** (accounts).
- **Delete**: type the document name to confirm.

| Action | Behaviour |
|---|---|
| `remind($recipientUuid, EnvelopeService)` | Rate limit 1 per recipient per 6 h (`remind:{id}`): "A reminder was sent recently. Try again later." Calls `EnvelopeService::remind` (new link, reminder email). Toast "Reminder sent to :name." |
| `void(EnvelopeService)` | Validates `voidReason` (required, 3–500). `EnvelopeService::void` sets voided and kills all links; recipients are emailed the reason |
| `requestDelete(Lifecycle)` | `confirmTitle` must equal the title (case-insensitive) or the error is "Type the document name exactly to confirm." Then `Lifecycle::requestDeletion`: a **completed** envelope gets a 7-day grace period (everyone is emailed and can still download); anything else is voided if open or held, then purged immediately. Redirects to the list |
| `cancelDelete(AuditLog)` | During the grace period: clears `delete_requested_at`, `purge_after` and `delete_reason`, deletes the pending `owner` retention notice, writes audit `delete_requested {cancelled: true}` |
| `signNow(AuditLog)` | Only when `ownerAsSigner()` is in `sent` or `viewed` and the envelope is open. Issues a new token (replacing the emailed link), writes audit `link_reissued {to: masked, via: 'sender dashboard (email already verified)'}` and redirects to `/s/{token}` |
| `retryTayon()` | Completed + connected: resets `tayon_push_status` and dispatches `PushToTayonJob` |
| `saveAsTemplate(Templates)` | Accounts only (403); 410 if purged; `templateName` required, ≤190 characters → `Templates::fromEnvelope` |

`ownerAsSigner($e)` returns the signer whose email equals the account email, or the guest's `sender_email` when it is verified. The sender-signs flow is tested in `SenderSignsTest`.

## Owner downloads (`App\Http\Controllers\FileController`, `throttle:files`)

| Route | Method | Rules |
|---|---|---|
| `GET /e/{envelope}/doc/{document}` (`envelopes.document`) | `ownerDocument` | owner only (404); streams the normalized PDF inline. 410 when the document file was purged |
| `GET /e/{envelope}/download/{file}` with `file ∈ final, certificate, audit` (`envelopes.download`) | `ownerDownload` | owner only. `audit` returns the JSON audit trail (`auditJsonFor`, also used by the export) in any status, **also after a purge** (the trail is kept; the link stays on purged envelopes). `final`/`certificate`: 410 if purged. `final` and `certificate` require completed, write audit `downloaded {file}`, and are named `{title-slug}-signed-{ID}.pdf` or `{title-slug}-certificate-{ID}.pdf` |

All file responses come from `Vault::response()` (decrypting stream, `Cache-Control: private, no-store`). Signer and participant downloads are documented in `docs/signing/`.

## Audit JSON format (`FileController::auditJson`)

```json
{ "envelope": {"uuid", "title", "status", "verification_id", "verify_url", "final_sha256", "certificate_sha256", "sent_at", "completed_at"},
  "chain": {"ok", "events", "broken_at", …},
  "hash_algorithm": "sha256(prev_hash || canonical_json(event)) — see docs/evidence/AUDIT-TRAIL.md",
  "events": [{"seq", "event", "description", "occurred_at": "… UTC", "actor_type", "actor", "ip", "user_agent", "payload", "prev_hash", "hash"}] }
```

It is served as an attachment `audit-{ID or uuid}.json`.

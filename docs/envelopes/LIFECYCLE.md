# Envelope Lifecycle: Reminders, Expiry, Watchdog, Retention and Export

The scheduled housekeeping in `App\Services\Lifecycle` (reminders, expiry, the finalize watchdog, retention notices, purges and tombstones, owner deletion) and the account export (`ExportJob`), with every config value involved. Read it before changing timing, deletion or export behaviour.

---

## Schedule (`routes/console.php`)

All commands run through `schedule:run` (cron every minute, user nginx). Every one of them except `checkpoint` uses `withoutOverlapping()`.

| Command | Frequency | Calls | Output |
|---|---|---|---|
| `simplesign:reminders` | hourly | `Lifecycle::sendReminders()` | `reminders sent: n` |
| `simplesign:expire` | every 15 min | `Lifecycle::expire()` | `expired: n` |
| `simplesign:finalize-watchdog` | every 10 min | `Lifecycle::finalizeWatchdog()` | `re-queued: n` |
| `simplesign:retention` | daily 04:10 | `Lifecycle::retention()` | JSON `{noticed, purged}` |
| `simplesign:checkpoint`, `simplesign:verify-chains` | daily 00:20, Sundays 05:00 | `AuditLog` (see `docs/evidence/`) | |
| `queue:prune-failed --hours=720` | daily | Laravel | |

## Config (`config/simplesign.php`)

| Key | Value | Used for |
|---|---|---|
| `envelope.default_expiry_days` | 30 | editor default and `send()` fallback |
| `envelope.max_expiry_days` | 120 | editor validation, cap in `send()` |
| `envelope.reminder_first_days` | 2 | default for new drafts |
| `envelope.reminder_every_days` | 3 | default for new drafts |
| `envelope.reminder_max` | 3 | automatic reminders per signer (0 = off) |
| `links.download_ttl_days` | 7 | participant download links; signer page downloads after completion |
| `retention.draft_days` | 30 | inactive drafts |
| `retention.closed_days` | 90 | declined, voided and expired envelopes |
| `retention.notice_days` | 7 | warning before each purge |
| `retention.owner_delete_grace_days` | 7 | download window after the owner deletes a completed envelope |
| `retention.export_ttl_days` | 7 | export ZIP lifetime |

## Reminders: `sendReminders(): int`

- Scope: envelopes with `status = sent` and `reminder_max > 0`, processed with `chunkById(100)`.
- Each signer in `sent` or `viewed` with `sent_at` set, and with `reminders_sent < reminder_max`, is due when:
  - the gap has passed since `last_reminded_at ?? sent_at`, where the gap is `reminder_first_days` for the first reminder and `reminder_every_days` after that;
  - and the envelope has not expired.
- Each due reminder calls `EnvelopeService::remind($e, $r, automatic: true)`. That issues a **new link** (the old one stops working), increments `reminders_sent`, sends the "Reminder: … is waiting for your signature" email and writes audit `reminder_sent`.

## Expiry: `expire(): int`

Every `sent` envelope with `expires_at < now()` goes through `EnvelopeService::expire()`:
- the status becomes `expired`;
- every `token_hash` is nulled;
- an `expired` audit event is written (actor system);
- `Notifier::expired` emails the owner: "“:title” expired before everyone signed".

Held envelopes never expire automatically.

## Finalize watchdog: `finalizeWatchdog(): int`

Sent envelopes whose every signer has signed and whose `updated_at` is more than 15 minutes old get `FinalizeEnvelopeJob::dispatch($id)` again. This recovers from a TSA or pyHanko outage after the job's own retries. The job is idempotent: it returns early unless the envelope is still `sent` and every signer has signed.

## Retention: `retention(): array` (never silent, tombstones kept)

1. **Inactive drafts.**
   - Scope: drafts that are not purged, have no `delete_requested_at`, and have `last_activity_at < now − (draft_days − notice_days)` (23 days).
   - Each gets `notice($e, 'draft_inactive', 7)`.
2. **Closed envelopes.**
   - Scope: `declined`, `voided` or `expired` envelopes that are not purged and have no deletion request, with `closed_at < now − (closed_days − notice_days)` (83 days). `closed_at` is set once by `decline`/`void`/`expire`, so later saves (admin actions, Tayon retries) do not push the clock back.
   - Each gets `notice($e, 'closed_retention', 7)`.
3. **Due purges.**
   - Scope: every `retention_notices` row with `done_at` null and `purge_at ≤ now`.
   - A missing or already purged envelope is marked done.
   - A `draft_inactive` notice is **cancelled** (row deleted) when the draft was sent or had activity after `notified_at`.
   - Otherwise `purge($e, kind)` runs and the notice is marked `done_at`.
4. **Expired exports.** Ready exports past `expires_at` have their vault ZIP deleted and become `status = expired` with `path` null.
5. **Temp files.** Files in `storage/app/private/tmp/*` older than 24 hours are deleted.

**`notice($e, $kind, $days)`** (protected):
- It creates one `RetentionNotice` per `(envelope, kind)`, so an envelope is never noticed twice, with `purge_at = now + days`.
- It emails the owner `Notifier::retentionNotice`, but only when the owner email is verified. **Intended:** a guest who never verified an address gets no notice before an inactive draft is purged, because an unproven address may not be the visitor's (emailing it would let anyone send TayonSign mail to a stranger). The editor tells guests "Drafts are kept for :d days without activity" instead.
- The `retention_notice` audit event is written by `Notifier::retentionNotice`.

**`purge($e, $why)`:**
- `Vault::deleteDir($e->uuid)` removes every document, signature image and final file.
- It sets `purged_at`; sets `delete_reason` (kept if already set); nulls `final_path` and `certificate_path`; and nulls `documents.path`.
- It writes audit `purged {reason, kept: 'envelope record, document hashes, audit trail'}` and logs `envelope purged`.

**What survives a purge (the tombstone):**
- the envelope row, recipients, fields and their values;
- all hashes (`upload_sha256`, `sha256`, `final_sha256`, `certificate_sha256`);
- the full audit chain.

So `/verify/{ID}` still confirms the record and says the files were deleted. Signer and owner file downloads answer **410**; the owner's audit JSON (`/e/{uuid}/download/audit`) keeps working.

## Owner deletion: `requestDeletion(Envelope $e)`

It is called from `Envelopes\Show::requestDelete` after the owner types the title.

**Every case:**
- sets `delete_requested_at`, `delete_reason = owner`, and `purge_after`;
- writes audit `delete_requested {purge_after}`;
- upserts the `owner` retention notice.

**Completed envelopes:**
- `purge_after = now + owner_delete_grace_days` (7).
- `Notifier::retentionNotice('owner')` emails the owner **and every recipient**, with fresh participant links to the signed PDF and the certificate.
- The retention run purges the envelope once the 7 days pass.
- **Keep it** (`Show::cancelDelete`) cancels the deletion.

**Any other status:**
- An open or held envelope is first voided with "The sender deleted this request.", and recipients are told.
- Then it is purged immediately.

The editor's **Delete draft** (`Editor::discard`) purges right away with reason `owner_discarded_draft` (kept as `delete_reason`), then sets `delete_requested_at`.

## Export everything (`App\Jobs\ExportJob`)

- **Trigger:** Account page → **Export** (`Account\Profile::export`), at most once per hour. It creates an `exports` row (`pending`) and dispatches `ExportJob($exportId)` on the default queue, with a timeout of 1800 s.
- **The job:**
  - It returns early unless the export is `pending` and its user exists.
  - It builds a ZIP in a vault temp file, covering every non-purged envelope of the user, with one folder per envelope named `{Y-m-d of sent or created} {title ≤60 characters, sanitized} {ID or uuid prefix}`:
    - `signed.pdf` and `certificate-of-completion.pdf` (completed envelopes only);
    - `original/{name}` for each document that still has a file;
    - `audit-trail.json` (`FileController::auditJsonFor`).
  - At the top level it adds `index.json` (`exported_at`, the account email, and per envelope: folder, title, status, verification_id, verify_url, final_sha256) and a `README.txt`.
  - It stores the ZIP **encrypted** at `exports/{uuid}.zip` and sets `status = ready`, `bytes`, `envelopes` (the count) and `expires_at = now + export_ttl_days`.
  - It emails `Notifier::exportReady`.
  - `failed()` sets `status = failed`.
- **Download:** `GET /account/export/{export}` (`account.export.download`, `auth`) goes to `FileController::export`. Only the owner can download, and only while the export is `ready`. An expired export answers 410. The file is served as `simplesign-export-{date}.zip`.

## Tests

`EnvelopeFlowTest`:
- `test_draft_retention_notices_then_purges_and_keeps_tombstone`
- `test_owner_deletion_of_completed_document_gives_grace_period`
- `test_reminder_replaces_the_link`
- `test_void_invalidates_links`

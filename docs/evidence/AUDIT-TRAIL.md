# Audit trail (append-only, hash-chained)

Reference for `App\Services\AuditLog`, the `audit_events` and `audit_checkpoints` tables, the hash algorithm, and every event the app records with its payload. Use it to add an event, debug a "broken chain", or explain the evidence to someone.

---

## Rules
- Write events **only** with `AuditLog::record()`. Never insert, update or delete `audit_events` by other means. The model throws `LogicException` on update or delete, and database triggers refuse both.
- Payloads must not contain document contents or secrets. Third-party emails are masked (`Notifier::maskEmail`, e.g. `ma••••@example.com`) where the event is about an email being sent.
- Add a human label for every new event name in `App\Support\AuditText::label()`, and a `detail()` line if the payload has something worth showing. Then add the strings to `lang/pt_BR.json` and `lang/es.json`.

## `record(Envelope $envelope, string $event, array $payload = [], ?Recipient $recipient = null, ?string $actorType = null, ?string $actorLabel = null)`
- **Actor type,** when not given:
  - `recipient` if a recipient is passed;
  - otherwise `admin` for `admin_access` by an admin;
  - otherwise `sender`.
  - Callers also pass `system`, `admin` or `sender` explicitly.
- **Actor id:** the recipient id, or `auth()->id()` for sender and admin events.
- **Actor label:**
  - recipient → `Name <email>`;
  - sender → `Sender label <owner email>`, or "sender (email not yet confirmed)";
  - otherwise the actor type.
  - Capped at 200 characters.
- **IP and user agent:** from the request (UA capped at 500 characters). They are null when running in the console, except during unit tests.
- **The write:** inside a transaction that **locks the envelope row** (`lockForUpdate`), so writers for one envelope are serialized:
  - `seq` = last seq + 1;
  - `prev_hash` = the last hash, or GENESIS (64 zeros);
  - `occurred_at` = UTC now with microseconds (`Y-m-d H:i:s.u`);
  - `hash` = `hashOf(row)`.

## Hash algorithm (`AuditLog::hashOf`)
```
hash = sha256( prev_hash || canonical_json )
canonical_json = json_encode({envelope_id:int, seq:int, event, actor_type, actor_id:int|null, actor_label, ip, user_agent,
                              payload: ksortDeep(payload) | null, occurred_at: "Y-m-d H:i:s.u" UTC},
                             JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION)
```
- The key order is fixed as above.
- Payload object keys are sorted recursively (`ksortDeep`); lists keep their order.
- An empty payload is hashed as `null`.
- `AuditEvent` sets `$dateFormat = 'Y-m-d H:i:s.u'`, because the time is hashed with microseconds and must be stored with them. The column is `dateTime('occurred_at', 6)`.

## `verify(Envelope)` → `['ok', 'events', 'broken_at', 'head']`
- Walks the envelope's events in `seq` order. For each event it checks:
  - `seq` is consecutive from 1;
  - `prev_hash` equals the previous event's hash;
  - the recomputed hash equals `hash`.
- `ok` is false when the envelope has no events.
- **Where it runs:**
  - the owner's envelope page;
  - the verify page and the certificate;
  - `audit.json` (`chain`);
  - `simplesign:verify-chains`, weekly on Sunday at 05:00. It exits 1 if any chain with events is broken, and prints `{uuid}: broken at seq N`.

## `checkpoint(Carbon $day)` → `?AuditCheckpoint`
- `simplesign:checkpoint {day?}` runs daily at 00:20 for yesterday (UTC).
- **What it computes:** a digest = sha256 over the previous checkpoint's digest (or GENESIS) followed by the `hash` of every event of that day, ordered by `id`.
- **Where it goes:** stored in `audit_checkpoints` (`day` unique, `events`, `last_event_id`, `digest`) and logged to the `daily` channel ("audit checkpoint").
- Returns null if that day already has a checkpoint.
- Backups keep historic copies, so rewriting the history later would no longer match older checkpoints.

## Tables and triggers
- `audit_events`:
  - `id, envelope_id, seq, event (40), actor_type (12), actor_id, actor_label (200), ip (45), user_agent (500), payload json, occurred_at datetime(6), prev_hash, hash`;
  - unique (`envelope_id`, `seq`).
- `audit_checkpoints`: `id, day (unique), events, last_event_id, digest, created_at`.
- **Triggers** (migration `2026_11_20_000200_create_simplesign_tables`):
  - **MariaDB/MySQL:** `audit_events_no_update`, `audit_events_no_delete`, `audit_checkpoints_no_update` and `audit_checkpoints_no_delete` each `SIGNAL SQLSTATE '45000'`. The DB user needs the `TRIGGER` privilege (see `docs/environments/`).
  - **SQLite (tests):** the same names, using `RAISE(ABORT)`.
- The migration's `down()` throws: the schema cannot be rolled back.
- Tests: `test_audit_events_are_append_only` and `test_tampering_is_detected_by_the_chain`.

## Event catalogue
The actor is `recipient` (R), `sender` (S), `system` (Y) or `admin` (A).

| Event | Actor | Recorded in | Payload | Label (`AuditText`) |
|-------|-------|-------------|---------|---------------------|
| `envelope_created` | S | `EnvelopeService::createDraft` | `title` | Envelope created |
| `document_added` | S | `EnvelopeService::addDocument`, `Templates` (from a template) | `name, pages, upload_sha256, sha256, source` (template: no upload hash, `source: template`) | Document added |
| `document_removed` | S | `EnvelopeService::removeDocument` | `name, sha256` | Document removed |
| `sender_verified` | S | `Envelopes\Editor` (guest email code) | `email, method: "email code"` | Sender email verified |
| `envelope_sent` | S | `EnvelopeService::send` | `verification_id, routing, signers, fields, expires_at, documents[{name,pages,sha256}], recipients[{name,email,role,order,auth}]` | Sent for signature |
| `held_for_review` | Y | `EnvelopeService::send` (AbuseGuard), `PublicController::report` | `reason` (`abuse report` for reports) | Held for review |
| `released` | A (label "administrator #‹admin id›") | `EnvelopeService::release` | — | Released after review |
| `invitation_sent` / `reminder_sent` | Y | `Notifier::invite` | `to` (masked) | Invitation emailed / Reminder emailed |
| `link_reissued` | S | `Envelopes\Show::signNow` | `to` (masked), `via` | Signing link re-sent |
| `cc_notified` | Y | `Notifier::ccNotice` | `to` (masked) | Copy recipient notified |
| `otp_sent` | R | `Sign\Session::sendOtp` | `to` (masked) | Access code emailed |
| `otp_failed` | R | `Sign\Session::verifyOtp` | — | Wrong access code |
| `otp_verified` | R | `Sign\Session::verifyOtp` | `method: email` | Access code verified |
| `document_viewed` | R | `EnvelopeService::recordView` (every signing-page load after the OTP) | `documents[{name, sha256}]` | Document opened |
| `consent_given` | R | `EnvelopeService::consent` | `disclosure_id, disclosure_version, locale, disclosure_sha256, statement` | Agreed to use electronic records and signatures |
| `signature_adopted` / `initials_adopted` | R | `EnvelopeService::adopt` | `method, sha256 (PNG), font` | Signature adopted / Initials adopted |
| `signed` | R | `EnvelopeService::finishSigning` | `fields, values_sha256, intent, documents[{name, sha256}]` | Signed |
| `declined` | R | `EnvelopeService::decline` | `reason` | Declined to sign |
| `voided` | S or A | `EnvelopeService::void` | `reason` | Voided by the sender |
| `expired` | Y | `EnvelopeService::expire` | — | Expired |
| `completed` | Y | `FinalizeEnvelopeJob` | `final_sha256, certificate_sha256` | All parties signed |
| `sealed` | Y | `FinalizeEnvelopeJob` (only when actually sealed) | `final_sha256, timestamp, tsa, certificate` (seal certificate SHA-256) | Sealed and time-stamped |
| `completion_emailed` | Y | `Notifier::completed` | `recipients` (count incl. owner) | Completed copy emailed |
| `downloaded` | S or R | `FileController` (owner, signer, participant) | `file` (`final`, `certificate`, `original: <name>`) | Downloaded |
| `copy_link_sent` | Y | `Notifier::copyLink` (verify page request) | `to` (masked) | Download link emailed |
| `delete_requested` | S | `Lifecycle` (owner deletion) / `Envelopes\Show::cancelDelete` | `purge_after` / `cancelled: true` | Deletion requested |
| `retention_notice` | Y | `Notifier::retentionNotice` | `kind, purge_at` | Deletion notice emailed |
| `purged` | Y | `Lifecycle::purge` | `reason, kept: "envelope record, document hashes, audit trail"` | Files deleted (record kept) |
| `admin_access` | A (label "administrator #id") | `AdminFileController::show` | `reason` (≤ 300), `file` | Opened by an administrator |
| `tayon_pushed` | Y | `PushToTayonJob` | `contacts` (count) | Saved to Tayon CRM |
| `abuse_reported` | R | `PublicController::report` | `reason` | Reported as abuse |

There is no `consent_withdrawn` event: withdrawing consent means declining (`declined`).

## Where events are shown
- **Owner's envelope page:** the label + detail timeline.
- **Certificate:** the "Event history" table.
- **Verify page:** only the chain result (`N events, verified now`), not the events.
- **`audit.json` and the account export:** every field, including `prev_hash`/`hash`. See [../signing/DOWNLOADS.md](../signing/DOWNLOADS.md).

# Database Schema

Every table of TayonSign with columns, types, defaults, indexes, status values and the append-only triggers. Use it before writing a query, a migration or a model change.

---

## Overview

- **Engine:** MariaDB or MySQL. Tests use in-memory sqlite.
- **Migrations** (`database/migrations/`):

| File | Creates |
|---|---|
| `0001_01_01_000000_create_users_table.php` | `users`, `password_reset_tokens`, `sessions` |
| `0001_01_01_000001_create_cache_table.php` | `cache`, `cache_locks` (Laravel defaults) |
| `0001_01_01_000002_create_jobs_table.php` | `jobs`, `job_batches`, `failed_jobs` (Laravel defaults) |
| `2026_11_20_000100_create_promo_slots_table.php` | `promo_slots`, seeded with one row per key in `App\Support\Promo::SLOTS` |
| `2026_11_20_000200_create_simplesign_tables.php` | every app table below, plus the append-only triggers. Its `down()` **throws**: rolling back would destroy legal records, so restore from backup instead |
| `2026_11_21_000100_default_routing_parallel.php` | changes the default of `envelopes.routing` and `templates.routing` to `parallel` |
| `2026_11_25_000100_envelope_closed_at.php` | adds `envelopes.closed_at`, backfilled for closed envelopes with `COALESCE(voided_at, updated_at)` |
| `2026_11_25_000200_drop_unused_columns_and_tables.php` | drops `envelopes.is_template_draft` and the never-used `saved_signatures` table (only when it is empty) |
| `2026_11_25_000300_encrypt_and_redact_email_log.php` | converts old `email_log.html` rows: redacts delivered (`sent`/`suppressed`) ones with `EmailLog::redact()`, then encrypts every row (irreversible `down()`) |
| `2026_11_25_000400_tayon_launch.php` | adds `users.tayon_account_uid`, `users.created_via`, `tayon_connections.source`, `tayon_connections.tayon_account_uid` (Tayon launch) |

- **Keys:** public identifiers are UUIDs (`uuid` column, the route key). Integer `id`s never appear in URLs.
- **No foreign key constraints** on the columns declared with a plain `foreignId()` and no `constrained()`. These are `audit_events.envelope_id`, `email_log.*`, `abuse_reports.*`, `retention_notices.envelope_id`, `recipients.disclosure_id`, `envelopes.tayon_connection_id` and `envelopes.template_id`. They are plain indexed or unindexed bigints, so the history survives when its parent row is deleted.
- **Hashes** are lowercase hex SHA-256 stored in `char(64)` columns.

---

## Envelope tables

### `envelopes`
One signing request (one or more PDFs, recipients and fields). The row is never deleted: a purge only removes files and keeps it as a tombstone.

| Column | Type | Null | Default | Meaning |
|---|---|---|---|---|
| id | bigint PK | | | |
| uuid | uuid unique | | | route key (`/e/{uuid}`) |
| user_id | FK users, `nullOnDelete` | yes | | owning account; null for guests |
| guest_token | uuid, index | yes | | owning browser (`ss_guest` cookie) for guests |
| sender_name | varchar(120) | yes | | shown in emails to recipients ("X via TayonSign") |
| sender_email | varchar(190), index | yes | | sender address; for guests this is the verified email |
| sender_verified_at | timestamp | yes | | when the sender's email was confirmed (set at creation for accounts) |
| title | varchar(190) | | | taken from the first PDF's name and editable |
| message | text | yes | | personal message shown in the invitation |
| locale | varchar(8) | | `en` | locale of the emails and certificate |
| status | varchar(16), index | | `draft` | `draft`, `sent`, `completed`, `declined`, `voided`, `expired` or `held` |
| routing | varchar(12) | | `parallel` | `parallel` or `sequential` |
| expires_at | timestamp | yes | | signing deadline |
| reminder_first_days | tinyint | | 2 | days before the first automatic reminder |
| reminder_every_days | tinyint | | 3 | days between later reminders |
| reminder_max | tinyint | | 3 | 0 = reminders off |
| verification_id | varchar(16) unique | yes | | 10-character Crockford base32 code, assigned on send |
| sent_at | timestamp | yes | | |
| completed_at | timestamp, index | yes | | set by `FinalizeEnvelopeJob` |
| voided_at, void_reason | timestamp, varchar(500) | yes | | |
| closed_at | timestamp | yes | | set once when the envelope is declined, voided or expired; the closed-envelope retention clock starts here |
| held_reason | varchar(500) | yes | | the `AbuseGuard` reason while status is `held` |
| final_sha256 | char(64), index | yes | | hash of the sealed signed PDF |
| certificate_sha256 | char(64), index | yes | | hash of the sealed standalone certificate |
| final_path, certificate_path | varchar(255) | yes | | vault paths, nulled on purge |
| final_bytes | bigint | yes | | |
| seal_info | json | yes | | pyHanko result subset: `ok, signed, disabled, signer_subject, signer_sha256, timestamp, timestamp_tsa, tsa_url, signing_time, entire_file` |
| tayon_connection_id | bigint | yes | | CRM connection used to push results back |
| tayon_push_status | varchar(16) | yes | | `pending`, `done` or `failed` |
| tayon_push_info | json | yes | | `{contacts, at}` or `{error, kind, at}` |
| template_id | bigint | yes | | template the draft was made from |
| ip, user_agent | varchar(45), varchar(500) | yes | | creator's request |
| last_activity_at | timestamp, index | yes | now on create | drives draft retention |
| delete_requested_at | timestamp | yes | | owner or retention deletion started |
| delete_reason | varchar(32) | yes | | `owner`, `draft_inactive`, `closed_retention` or `owner_discarded_draft` (Delete draft in the editor) |
| purge_after | timestamp, index | yes | | when files will be purged after an owner deletion |
| purged_at | timestamp | yes | | files removed; the row is a tombstone |
| created_at, updated_at | timestamps | | | |

Index: `(user_id, status)`.

### `documents`
One PDF of an envelope, after normalization.

| Column | Type | Null | Default | Meaning |
|---|---|---|---|---|
| id, uuid | bigint PK, uuid unique | | | |
| envelope_id | FK envelopes, `cascadeOnDelete` | | | |
| position | smallint | | 0 | order inside the envelope (1-based when created by the app) |
| name | varchar(190) | | | cleaned filename, always ending in `.pdf` |
| source | varchar(16) | | `upload` | `upload`, `tayon` or `template` |
| upload_sha256 | char(64), index | | | hash of exactly what was uploaded |
| sha256 | char(64), index | | | hash of the normalized PDF shown to signers |
| path | varchar | yes | | vault path `{envelope uuid}/docs/{doc uuid}.pdf`; null after purge |
| bytes | bigint | | | |
| pages | smallint | | | |
| page_sizes | json | | | `[[w,h], …]` in points, with page rotation applied |

### `recipients`

| Column | Type | Null | Default | Meaning |
|---|---|---|---|---|
| id, uuid | bigint PK, uuid unique | | | |
| envelope_id | FK, cascade | | | |
| role | varchar(8) | | `signer` | `signer` or `cc` |
| name | varchar(120) | | | empty for unfilled template roles |
| email | varchar(190), index | | | lowercase |
| company | varchar(120) | yes | | prefills the company field |
| routing_order | smallint | | 1 | signing group (always 1 in parallel; 99 for cc) |
| auth | varchar(12) | | `link` | `link` or `email_otp` (link + 6-digit access code) |
| color | tinyint | | 0 | index into `Recipient::COLORS` (0–7) |
| token_hash | char(64) unique | yes | | SHA-256 of the current signing-link token; nulled on void or expiry |
| status | varchar(12) | | `pending` | `pending`, `sent`, `viewed`, `signed`, `declined` or `cc` |
| sent_at, viewed_at, otp_verified_at, consented_at, signed_at, declined_at | timestamp | yes | | milestones |
| disclosure_id | bigint | yes | | the `disclosures` version consented to |
| decline_reason | varchar(1000) | yes | | |
| sign_ip, sign_user_agent | varchar(45), varchar(500) | yes | | captured at Finish |
| last_reminded_at | timestamp | yes | | |
| reminders_sent | tinyint | | 0 | automatic reminders only |
| tayon_contact_uid | varchar(40) | yes | | CRM contact picked for this recipient |
| template_role | varchar(60) | yes | | role name when created from a template |

### `fields`

| Column | Type | Null | Default | Meaning |
|---|---|---|---|---|
| id, uuid | bigint PK, uuid unique | | | uuid is generated by the browser editor |
| envelope_id, document_id, recipient_id | FK, cascade | | | the owner is always a signer |
| type | varchar(12) | | | `signature`, `initials`, `date`, `text`, `checkbox`, `name`, `email`, `company`, `dropdown` or `radio` |
| page | smallint | | | 1-based |
| x, y, w, h | decimal(8,6) | | | fractions of the page (0–1), origin at the top left |
| required | bool | | true | checkboxes default to false |
| label | varchar(120) | yes | | label shown to the signer |
| options | json | yes | | `{"choices": [...]}` for dropdown and radio (≤30 choices, ≤80 characters each); `{"format": …}` optional for date |
| value | text | yes | | filled at Finish (`adopted` for signature/initials, `1` for a ticked checkbox) |
| filled_at | timestamp | yes | | |

### `signatures`
The marks a signer adopted for one envelope.

| Column | Type | Meaning |
|---|---|---|
| envelope_id, recipient_id | FK, cascade | |
| kind | varchar(10) | `signature` or `initials` |
| method | varchar(10) | `typed`, `drawn` or `uploaded` |
| typed_text, font | varchar(120), varchar(40), nullable | for typed marks (fonts: `dancing-script`, `great-vibes`, `caveat`, `homemade-apple`) |
| path | varchar | vault path `{envelope}/sig/{recipient}-{kind}-{rand}.png` (re-encoded PNG) |
| sha256 | char(64) | PNG hash |
| adopted_at | timestamp | |

### `templates`

| Column | Type | Meaning |
|---|---|---|
| uuid | uuid unique | route key |
| user_id | FK users, cascade | accounts only |
| name | varchar(190) | |
| message | text, nullable | |
| routing | varchar(12), default `parallel` | |
| roles | json | `[{key:"r1", name, role, order, auth, color}]` |
| documents | json | `[{key:"d1", name, path:"templates/{tpl uuid}/{doc uuid}.pdf", sha256, upload_sha256, bytes, pages, page_sizes}]` |
| fields | json | `[{role:"r1", doc:"d1", type, page, x, y, w, h, required, label, options}]` |
| uses | int, default 0 | incremented by `Templates::use` |

---

## Evidence tables

### `audit_events` (append-only)
One hash chain per envelope. Rows are written only by `App\Services\AuditLog::record()`.

| Column | Type | Meaning |
|---|---|---|
| envelope_id | bigint, index (no FK) | |
| seq | int | 1, 2, 3… per envelope; unique `(envelope_id, seq)` |
| event | varchar(40) | `envelope_created`, `document_added`, `document_removed`, `sender_verified`, `envelope_sent`, `held_for_review`, `released`, `invitation_sent`, `reminder_sent`, `cc_notified`, `otp_sent`, `otp_verified`, `otp_failed`, `document_viewed`, `consent_given`, `signature_adopted`, `initials_adopted`, `signed`, `declined`, `voided`, `expired`, `completed`, `sealed`, `completion_emailed`, `downloaded`, `copy_link_sent`, `link_reissued`, `abuse_reported`, `admin_access`, `tayon_pushed`, `retention_notice`, `delete_requested`, `purged` (texts in `App\Support\AuditText`) |
| actor_type | varchar(12) | `sender`, `recipient`, `system`, `admin` or `public` |
| actor_id, actor_label | bigint, varchar(200), nullable | |
| ip, user_agent | nullable | |
| payload | json | event details |
| occurred_at | datetime(6) | UTC with microseconds (it is hashed) |
| prev_hash, hash | char(64) | `hash = sha256(prev_hash ‖ canonical JSON)`; the first `prev_hash` is 64 zeros |

### `audit_checkpoints` (append-only)
A daily digest over all events. Columns: `day` (date, unique), `events`, `last_event_id`, `digest` char(64), `created_at`.

### Triggers
Created by the main migration, on MariaDB and also on sqlite in tests:

```sql
CREATE TRIGGER audit_events_no_update      BEFORE UPDATE ON audit_events      FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'audit_events is append-only';
CREATE TRIGGER audit_events_no_delete      BEFORE DELETE ON audit_events      FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'audit_events is append-only';
CREATE TRIGGER audit_checkpoints_no_update BEFORE UPDATE ON audit_checkpoints FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'audit_checkpoints is append-only';
CREATE TRIGGER audit_checkpoints_no_delete BEFORE DELETE ON audit_checkpoints FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'audit_checkpoints is append-only';
```

- The DB user needs the `TRIGGER` privilege. With binary logging on, it also needs `log_bin_trust_function_creators=1` (see `docs/environments/SETUP.md`).
- Check them with `SHOW TRIGGERS`.
- A dump must include `--triggers`.

### `disclosures`
The versioned ESIGN consumer disclosure. Columns: `locale`, `version` (unique together), `title`, `body` (longtext markdown), `sha256`, `published_at`. Rows are created by `Disclosure::current()` when `resources/disclosures/{locale}.md` changes.

---

## Verification, email and abuse tables

| Table | Columns | Notes |
|---|---|---|
| `sender_verifications` | `email` (index), `code_hash` = sha256(code ‖ APP_KEY), `guest_token`, `attempts` (default 0), `expires_at`, `verified_at`, `ip`, timestamps | guest sender 6-digit codes (10-minute TTL, 5 attempts) |
| `recipient_otps` | `recipient_id` (FK, cascade), `code_hash`, `attempts`, `expires_at`, `used_at`, timestamps | signer access codes (`auth = email_otp`) |
| `email_checks` | `email` (unique), `result` (`valid` or `bad`), `reason` (varchar 60), `suggestion`, `fail_open` (bool), `checked_at` | verdict cache from the Tayon validator: valid 30 days, bad 7 days, fail-open 1 hour |
| `email_log` | `envelope_id` (index), `recipient_id`, `type` (varchar 32, index), `to_email` (index), `to_name`, `reply_to`, `subject`, `html` (mediumtext, **encrypted** by the model cast; redacted after delivery, see `docs/email/ABOUT.md`), `status` (`queued`, `sent`, `failed` or `suppressed`; default `queued`, index), `attempts`, `error` (500), `sent_at`, timestamps | every outgoing email; `type` examples: `sender_code`, `manage_link`, `password_reset`, `email_change_code`, `invite`, `reminder`, `completed`, `declined_notice`, `voided` |
| `suppressions` | `recipient_email`, `sender_email` (null = every sender), `created_at`; unique `(recipient_email, sender_email)` | "Stop emails from this sender" |
| `abuse_reports` | `envelope_id` (index), `recipient_id`, `reporter_email`, `reason` (`spam`, `phishing`, `fraud` or `other`), `details`, `ip`, `status` (`open` or `resolved`, index), `resolved_by`, `resolution` (32), `resolved_at`, timestamps | from the report link in emails |
| `sender_flags` | `email` (unique), `status` (`blocked` or `trusted`), `reason` (500), `admin_id`, timestamps | admin block or trust list |

## Lifecycle and account tables

| Table | Columns | Notes |
|---|---|---|
| `retention_notices` | `envelope_id` (index), `kind` (`draft_inactive`, `closed_retention` or `owner`), `notified_at`, `purge_at`, `done_at`; unique `(envelope_id, kind)` | one notice per kind; `done_at` set when the purge ran |
| `exports` | `uuid`, `user_id` (FK, cascade), `status` (`pending`, `ready`, `failed` or `expired`), `path` (`exports/{uuid}.zip`), `bytes`, `envelopes`, `expires_at`, timestamps | "Export everything" ZIPs |
| `tayon_connections` | `user_id` (FK, cascade), `source` (16, `manual` or `tayon_launch`, default `manual`), `tayon_account_uid` (40, nullable, index), `label`, `token` (text, Laravel `encrypted` cast), `account_name`, `last_used_at`, timestamps | Tayon Integration Keys |
| `admin_actions` | `admin_id` (FK users, nullOnDelete), `action` (64), `target_type` (32), `target_id`, `meta` json, timestamps | admin audit log, including break-glass reasons |
| `promo_slots` | `key` (32, unique), `mode` (`off`, `html` or `image`; default `html`), `html` json (locale → html), `images` json (breakpoint → `{file, w, h}`), `link_url` (500), `alt` json, `updated_by` (FK users, nullOnDelete), timestamps | marketing slots |
| `users` | `name`, `email` (unique), `tayon_account_uid` (40, nullable, unique: the linked Tayon login), `created_via` (16, `password` or `tayon`, default `password`), `email_verified_at`, `password`, `is_admin` (bool), `status` (`active` or `blocked`, index), `locale` (8), `preferences` json, `last_login_at`, `last_login_ip`, `remember_token`, timestamps | |
| `password_reset_tokens`, `sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs` | Laravel defaults | the queue uses the `database` driver (`jobs`); sessions and cache use `file` in prod |

---

## Status values at a glance

| Column | Values |
|---|---|
| `envelopes.status` | draft · sent · held · completed · declined · voided · expired |
| `recipients.status` | pending → sent → viewed → signed, or declined; `cc` for copy recipients |
| `envelopes.tayon_push_status` | null · pending · done · failed |
| `email_log.status` | queued · sent · failed · suppressed |
| `exports.status` | pending · ready · failed · expired |
| `users.status` | active · blocked |
| `sender_flags.status` | blocked · trusted |
| `abuse_reports.status` | open · resolved |

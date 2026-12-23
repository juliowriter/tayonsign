# Admin pages

What every admin Livewire page shows, its filters, and each action method with its exact effect. Use it when changing an admin screen or answering "what does this button do".

---

## Dashboard — `Admin\Dashboard` (`/admin`)

Property `$days` (7, 30 or 90; anything else → 30), switched with `$set('days', n)`. Period starts at `now()->subDays(days-1)->startOfDay()`.

| Block | Source |
|---|---|
| Sent today / in period / total | `envelopes.sent_at` |
| Completed + completion rate | `completed_at` in period; rate = completed among envelopes sent in the period |
| Median time to complete | minutes `sent_at → completed_at`, last 2,000 completed in period |
| Signatures | `recipients.signed_at` in period |
| Active senders, guest share | distinct `COALESCE(user_id, sender_email)`; % envelopes with `user_id` null |
| Accounts | total, new in period, blocked |
| Emails | `email_log` sent / failed in period |
| Encrypted storage | `Vault::bytesUsed()`, cached 10 min (`admin:vault-bytes`) |
| Alerts | open abuse reports and held envelopes, linking to the Abuse queue |
| Charts (ApexCharts) | per day: sent by accounts, sent by guests, completed; new accounts |
| Breakdowns | status of envelopes sent in period; document `source` (upload / tayon / template); signature `method` (typed / drawn / uploaded); signer `auth` (link / email_otp) |
| Lists | latest 8 sent envelopes; 8 most active senders in period |

No actions besides the period switch.

## Envelopes — `Admin\Envelopes` (`/admin/envelopes`)

Paginated 30, newest first. Filters (in the URL): `q` (title LIKE, `sender_email` LIKE, exact `verification_id` (upper-cased), exact `uuid`, or any recipient email LIKE) and `status` (`all` or one envelope status). Shows created, title, owner (account or "Guest"), status, signed count, "purged" marker. Read-only; rows link to the detail page.

## Envelope detail — `Admin\EnvelopeShow` (`/admin/envelopes/{uuid}`, view `livewire/admin/envelope-show`)

`#[Locked] $envelopeId`. Shows metadata, held reason, recipients, the full audit trail (rendered with `AuditText`) with the chain check (`AuditLog::verify`: "chain intact" / "chain broken at N"), the last 50 `email_log` rows, abuse reports, the sender message, and the sender flag.

| Method | Input | Effect |
|---|---|---|
| `release()` | — (confirm) | `EnvelopeService::release`: only if `held` → status `sent`, audit `released` (actor `administrator #‹admin id›`), owner email `released`, routing starts (invites/CC notices). Logs `envelope.release` |
| `void()` | `voidReason` 3–500 chars | `EnvelopeService::void`: only `sent`/`held` → `voided`, all signer tokens cleared, audit `voided`, email `voided` to every recipient already sent to (reason quoted). Logs `envelope.void` |
| `flagSender('blocked')` | — (confirm) | `SenderFlag` for the owner email = `blocked` (reason "from envelope ‹uuid›"); if the owner has an account: `users.status = blocked`, remember token cleared. Blocked senders cannot request a sender code or send |
| `flagSender('trusted')` | — | `SenderFlag` = `trusted`: `AbuseGuard` skips its velocity/content checks for this sender |
| `flagSender('none')` | — | Deletes the flag. If the flag was `blocked` and the owner account is `blocked`, the account is set back to `active` (undoes "Block sender") |
| `openFile($file)` | `reason` 10–300 chars | Stores a one-time session grant and redirects to the break-glass route with `?grant=` ([BREAK-GLASS.md](BREAK-GLASS.md)); `$file` = a document uuid, `final` or `certificate` |

All flag actions log `sender.{status}` with the email.

## Abuse queue — `Admin\Abuse` (`/admin/abuse`)

| Section | Content |
|---|---|
| Held for review | every `held` envelope: title (→ detail), owner email, `held_reason`, age |
| Open reports | `abuse_reports.status = open`: envelope, reporter, reason, details |
| Recently resolved | last 20 resolved reports with resolution |

`resolve($id, $resolution)` — buttons **No action** (`no_action`) and **Actioned** (`actioned`): status `resolved`, `resolution` (≤32), `resolved_by`, `resolved_at`; logs `abuse.resolve`. Releasing, voiding or blocking is done on the envelope detail page. Held envelopes come from `AbuseGuard` on send or from phishing/fraud reports ([../email/SUPPRESSIONS.md](../email/SUPPRESSIONS.md)).

## Users — `Admin\Users` (`/admin/users`)

Paginated 25, newest first, with envelope and template counts and last sign-in. Filters (URL): `search` (name or email LIKE, `%`/`_` escaped) and `status` tabs `all`, `active`, `blocked`, `admins`.

`toggleBlock($id)` (confirm; not on yourself): `status` active ↔ blocked; on block the remember token is cleared (the session ends on the next request via `EnsureNotBlocked`). Logs `block`/`unblock`.

## User detail — `Admin\UserShow` (`/admin/users/{id}`, view `livewire/admin/user-show`)

`#[Locked] $userId`. Shows profile, member since, last sign-in, counts (sent, completed, templates), last 50 envelopes, last 20 templates, last 20 `admin_actions` on this user (with admin name).

| Method | Effect (never on your own account) |
|---|---|
| `toggleBlock()` | As in Users. Logs `block`/`unblock` |
| `toggleAdmin()` | Flips `is_admin`. Logs `promote`/`demote` |
| `deleteUser()` | Logs `delete` first; every envelope of the user becomes guest-owned by the account email (`user_id`/`guest_token` null, `sender_email` = user email, `sender_verified_at` = now) so signed records survive; deletes each template through `Templates::delete` (vault files too); deletes the user; redirects to the list |

## Email log — `Admin\Emails` (`/admin/emails`)

Paginated 50, newest first. Filters (URL): `q` (recipient email LIKE) and `status` (`all`, `queued`, `sent`, `failed`, `suppressed`). Columns: when, type, to, subject, status (+ error). Bodies are never shown.

`retry($id)`: only for `failed` rows → status `queued`, error cleared, `SendMailJob::dispatch`; logged as `email.retry` in `admin_actions` (target `email_log`, meta `type`).

## System health — `Admin\Health` (`/admin/health`)

Read-only list of checks (green/red); the page links to `docs/environments/BACKUP-RECOVERY.md`.

| Check | Red when |
|---|---|
| Queue: pending jobs | any job available for more than 10 min |
| Queue: failed jobs | a failed job in the last 24 h |
| Envelopes stuck finalizing | `sent` envelopes whose signers all signed, untouched for 15 min |
| Last seal | last completed envelope's `seal_info.signed` empty (shows TSA used) |
| Sealing certificate | `seal-cert.pem` in `simplesign.seal.dir` missing or expiring within 60 days (shows CN) |
| Sealing enabled | `Sealer::enabled()` false |
| Emails failed (24 h) | any |
| Email validator fail-open (24 h) | ≥10 `email_checks` rows with `fail_open` |
| Last audit checkpoint | latest `audit_checkpoints.day` older than 2 days |
| Free disk space | ≤5 GB on the `storage` filesystem |
| Last successful backup | `storage/app/last-backup` missing or older than 30 h |
| Tayon CRM API | informational: "demo mode" or the API URL |

## Promo boxes — `Admin\Promos` (`/admin/promos`)

See [PROMOS.md](PROMOS.md).

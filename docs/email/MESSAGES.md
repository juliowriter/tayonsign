# Email catalogue

Every email TayonSign sends: the `Notifier` method, its `email_log.type`, trigger, recipient, subject, links and locale. Use it to find where a message comes from or to change its wording.

---

## Locale rule

- Methods taking an `Envelope`/`Recipient` run inside `Notifier::as()` → **envelope locale** (`envelopes.locale`, fallback `en`).
- `passwordReset` uses the user's `locale` (fallback: current locale). `senderCode`, `manageLink`, `emailChangeCode` and `exportReady` use the **current request locale** (the visitor's/session locale; for `exportReady`, run inside `ExportJob`, the queue worker's default locale).
- Dates in subjects/bodies use `M j, Y` (UTC).

## Guest sender

| Method | `type` | Trigger (caller) | To | Subject | Links / content |
|---|---|---|---|---|---|
| `senderCode($email, $code)` | `sender_code` | Guest presses "send code" in the editor (`Envelopes\Editor::requestSenderCode`) | Guest email | "Your TayonSign verification code: :code" | 6-digit code, expires in `links.otp_ttl_minutes` (10) |
| `manageLink($email)` | `manage_link` | (a) after a guest sends (`Editor`, after `send`); (b) "email me a link" on `/documents` (`Envelopes\Index::sendLink`, only if the email owns guest envelopes, 5/h per IP); (c) verify page copy request by the owner (`VerifyController::requestCopy`) | Guest email | "Manage your TayonSign documents" | Button: `URL::temporarySignedRoute('sender.magic', +links.manage_ttl_days (7))` |

## Recipients

| Method | `type` | Trigger | To | Subject | Links / content |
|---|---|---|---|---|---|
| `invite($r, $token)` | `invite` | `EnvelopeService::inviteNext` (new token via `Recipient::issueToken`): first signer group on send/release, next routing order after each signature (sequential), all pending signers (parallel) | Signer | ":sender sent you “:title” to sign" | Button `route('sign.show', $token)`; sender message quoted; expiry date; "link is personal". Reply-To owner. **Suppressible**, abuse footer. Audit `invitation_sent` |
| `invite($r, $token, reminder: true)` | `reminder` | `EnvelopeService::remind` — automatic (`simplesign:reminders` → `Lifecycle::sendReminders`) or manual "Remind" on the sender's envelope page (`Envelopes\Show::remind`). Only for status `sent`/`viewed`; issues a new token, so the old link stops working | Signer | "Reminder: “:title” is waiting for your signature" | Same as invite, "still needed" heading. Suppressible. Audit `reminder_sent` |
| `recipientCode($r, $code)` | `recipient_code` | Signer requests an access code (`Sign\Session::sendOtp`, 5/h per recipient) when `recipients.auth = email_otp` | Signer | "Your access code for “:title”: :code" | 6-digit code, 10 min |
| `ccNotice($r)` | `cc_notice` | `EnvelopeService::startRouting` for every `cc` recipient | CC recipient | ":sender sent “:title” for signature" | Sender message quoted, no link. Reply-To owner. Suppressible, abuse footer. Audit `cc_notified` |
| `copyLink($r)` | `copy_link` | "Email me a fresh link" on `/verify/{ID}` (`VerifyController::requestCopy`) for a participant of a completed, not purged envelope (5/h per IP; same answer whatever the email) | Participant | "Your copy of “:title”" | Buttons: signed PDF + Certificate (`participantLink`, 7 days) + `linkNote`. Audit `copy_link_sent` |
| `completed($e)` (per recipient) | `completed` | `FinalizeEnvelopeJob` after the sealed PDF is stored | Every recipient (signers and CC) | "Completed: “:title”" | Buttons: signed PDF + Certificate (7-day links), verification ID + URL, `linkNote` |
| `declined($e, $by)` (to others) | `declined_notice` | `EnvelopeService::decline` | Other signers with status `signed`, `sent` or `viewed` | "“:title” was declined" | No link |
| `voided($e)` | `voided` | `EnvelopeService::void` (owner or admin) | Every recipient with `sent_at` set | "“:title” was cancelled" | Void reason quoted; no link |
| `retentionNotice($e, 'owner', …)` (per recipient) | `retention_notice` | Owner deletes a **completed** envelope (`Lifecycle::requestDeletion`; purge after `retention.owner_delete_grace_days`) | Every recipient | "“:title” will be deleted on :date" | Buttons: signed PDF + Certificate (7-day links) |

## Envelope owner (sender)

All via `toOwner()`: to `$e->ownerEmail()`, envelope locale, no Reply-To, default footer.

| Method | `type` | Trigger | Subject | Button |
|---|---|---|---|---|
| `signerCompleted($e, $r)` | `signer_completed` | A signer finishes (`EnvelopeService` sign) | ":name signed “:title”" | See progress → `envelopes.show` |
| `completed($e)` (owner copy) | `completed` | `FinalizeEnvelopeJob` | "Completed: “:title”" | Open the document → `envelopes.show`; verification ID. Audit `completion_emailed` (count = recipients + 1) |
| `declined($e, $by)` | `declined` | A signer declines | ":name declined to sign “:title”" | Open the document; decline reason quoted |
| `expired($e)` | `expired` | `EnvelopeService::expire` (from `simplesign:expire`) | "“:title” expired before everyone signed" | Open the document |
| `held($e)` | `held` | `EnvelopeService::send` when `AbuseGuard` holds it | "“:title” is being reviewed" | none |
| `released($e)` | `released` | Admin releases a held envelope (`EnvelopeService::release`) | "“:title” was sent" | See progress |
| `retentionNotice($e, $kind, $purgeAt)` | `retention_notice` | `Lifecycle::notice` (only when the owner email is verified): `draft_inactive` (draft unused `retention.draft_days`), `closed_retention` (voided/declined/expired), `owner` (owner deleted it) | "“:title” will be deleted on :date" | Open the document. Audit `retention_notice` |

## Account

| Method | `type` | Trigger | To | Subject | Link |
|---|---|---|---|---|---|
| `exportReady($user, $export)` | `export_ready` | `ExportJob` finished the ZIP | Account email | "Your TayonSign export is ready" | `route('account.export.download', uuid)`, available `retention.export_ttl_days` (7) |
| `passwordReset($user, $url)` | `password_reset` | `ForgotPassword::send`, account exists and is not blocked; 5/h per IP | Account email | "Reset your TayonSign password" | `route('password.reset', token, email)`, 60 minutes (link removed from the log after delivery) |
| `tayonLinkConfirm($user, $url)` | `tayon_link` | `Auth\TayonLink::emailLink` (Tayon launch for an existing unlinked account; 3 per 15 min per session) | Account email | "Confirm linking your TayonSign account to Tayon" | `tayon.link.confirm` signed, 30 minutes, same browser session only (link removed from the log after delivery) |
| `emailChangeCode($user, $newEmail, $code)` | `email_change_code` | `Account\Profile::saveProfile` with a new email (3/h per user) | The **new** address | "Your TayonSign verification code: :code" | 6-digit code, `links.otp_ttl_minutes` (10); body dropped from the log after delivery |

## Which emails can be suppressed

Only `invite`, `reminder` and `cc_notice` (requests initiated by a sender). Codes, copies, completion, decline/void/retention notices and account mail are always sent. See [SUPPRESSIONS.md](SUPPRESSIONS.md).

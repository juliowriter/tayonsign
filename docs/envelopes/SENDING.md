# Sending an Envelope

What happens from **Send for signature** to the first invitations: the pre-send gates, `EnvelopeService::send()`, the abuse hold, routing groups (parallel and sequential), the emails triggered at each step and the audit events written. Reference it when changing send rules, routing or who gets emailed when.

---

## Gates before `send()`

They run in order, in `Editor::send()`:

1. **Turnstile** for guests only (`ProtectsForm::passesBotCheck('send', 'send')`). Accounts skip it.
2. `saveSettings()` validation (title, message, sender name, expiry, reminders). See [EDITOR.md](EDITOR.md).
3. **Blocked sender:** `SenderFlag::isBlocked($e->ownerEmail())` or `User::isBlocked()`. Error: "This account cannot send documents…"
4. **`EnvelopeService::sendProblems($e)`** must return an empty list. Possible problems:

| Problem | Condition |
|---|---|
| "Add at least one PDF." | no documents |
| "Add at least one signer." | no recipient with role signer |
| "Place a signature or initials field for :name." | a signer without a `signature` or `initials` field |
| "Confirm your email address." | `sender_email` or `sender_verified_at` missing (guests verify with the emailed code) |
| "Enter your name." | `sender_name` empty |

`send()` itself re-checks `assertDraft` and `sendProblems`, and throws `RuntimeException` if either fails.

## `EnvelopeService::send(Envelope $e)`

1. **Expiry:** keeps a future `expires_at` (the editor always sets one). Otherwise it uses `envelope.default_expiry_days` (30), capped at `max_expiry_days` (120).
2. `forceFill`:
   - `verification_id = newVerificationId()` (10 characters, Crockford base32, unique);
   - `status = sent`, `sent_at = now()`, `expires_at`;
3. Audit **`envelope_sent`** with a full snapshot:
   - `verification_id`, `routing`, signer and field counts, `expires_at`;
   - `documents[{name, pages, sha256}]`;
   - `recipients[{name, email, role, order, auth}]`.
4. **Abuse check:** `AbuseGuard::reviewReason($e)` returns null or a reason (details in `docs/security/`). With a reason:
   - `status = held`, `held_reason = reason`;
   - audit `held_for_review` (actor system);
   - `Notifier::held` emails the owner "Your document is under a quick review";
   - **nothing is sent to recipients**, and `send()` returns.

   The checks:
   - more distinct recipients per hour or day than the tier limit (guest 20/60, account 100/500, Tayon-connected 300/2000);
   - the same PDF hash sent to more than `velocity.same_document_day` (40) recipients in 24 hours;
   - more than 3 links, a URL shortener, a raw-IP link, or phishing words in the title or message.

   Senders in `sender_flags` with status `trusted` skip all of them.
5. Otherwise **`startRouting($e)`**.

An admin's **Release** (`EnvelopeService::release`) sets `status = sent`, clears `held_reason`, writes audit `released` (actor admin), sends `Notifier::released` ("Review finished") to the owner and then calls `startRouting`.

## Routing

**`startRouting($e)`:**
- Every `cc` recipient gets `status = cc`, `sent_at`, and `Notifier::ccNotice` ("You will get a copy"; audit `cc_notified`).
- Then `inviteNext($e)`.

**`inviteNext($e)`:**
- **Parallel:** every signer still `pending` is invited at once. `routing_order` is 1 for all of them.
- **Sequential:** only `pending` signers whose `routing_order` equals `Envelope::currentRoutingOrder()` are invited. That is the lowest order that still has an unsigned signer, so several signers can share an order and form a group. A guard returns early while anyone with a lower order has not signed.
- **Each invitation:**
  - `Recipient::issueToken()` gives a fresh 48-character link token;
  - `status = sent`, `sent_at`;
  - `Notifier::invite($r, $token)` sends the invite email with **Review and sign** → `route('sign.show', $token)`, the sender's message and the expiry date;
  - audit `invitation_sent` with the masked email.

**After each signature** (`finishSigning`, see `docs/signing/`):
- `Notifier::signerCompleted` emails the owner ":name signed…".
- When every signer has signed, `FinalizeEnvelopeJob::dispatch($e->id)` runs on the `pdf` queue.
- Otherwise `inviteNext()` invites the next group.

## Emails triggered by sending

All go through `Notifier::queue()` → `email_log` → `SendMailJob` (queue `mail`) → Rexset. Details are in `docs/email/`.

| `email_log.type` | To | When |
|---|---|---|
| `sender_code` | guest sender | "Send code" in the Send step |
| `manage_link` | guest sender | right after a guest's send (a signed link to `/sender/magic`, 7 days) |
| `held` | owner | envelope held |
| `released` | owner | admin released it |
| `cc_notice` | cc recipients | routing starts |
| `invite` | signers whose turn it is | routing starts, then after each group |
| `recipient_code` | signer with `auth = email_otp` | when they open the link (signing page) |
| `signer_completed` | owner | each signature |
| `completed` | every participant + owner | after sealing (links to the files, 7 days) |

Recipient-facing invite and cc emails:
- are **suppressible** (`Suppression::blocks`), so a suppressed address is logged with status `suppressed` and never sent;
- use `reply_to` = the owner's email;
- carry the report-abuse and unsubscribe links.

## Manual reminders and resends

`EnvelopeService::remind($e, $r, $automatic = false)` works only while the envelope is `sent` and the recipient is `sent` or `viewed`. It:
- issues a **new** token (the old link stops working);
- sets `last_reminded_at`, and increments `reminders_sent` only for automatic reminders;
- sends `Notifier::invite(..., reminder: true)`: subject "Reminder: …" with the new link; audit `reminder_sent`.

The owner's **Remind** button on the envelope page is rate-limited to one per recipient per 6 hours. Automatic reminders are covered in [LIFECYCLE.md](LIFECYCLE.md).

## Tests

`EnvelopeFlowTest`:
- `test_full_sequential_flow_completes_and_verifies`
- `test_parallel_invites_everyone_at_once`
- `test_reminder_replaces_the_link`
- `test_phishing_like_message_is_held_for_review`
- `test_disposable_and_typo_addresses_are_rejected`

# Guest senders

How someone without an account proves their email to send, keeps access to their documents across devices with a magic link, and how guest data moves into an account. Reference this when changing the Editor's "Review & send" step, the Documents page link form, or ownership.

---

## Flow

1. **Upload** creates a draft owned by the `ss_guest` cookie (`EnvelopeService::createDraft` → `fillOwner()`). If the browser already has a verified email (`ss_sender`), the draft gets `sender_email` + `sender_verified_at` immediately.
2. **Review & send step** (`Envelopes\Editor`): the guest enters name and email.
3. **Request code** `requestSenderCode()`:
   - `passesBotCheck('sender_code', 'senderEmail')` (Turnstile once per session);
   - `EmailCheck::check()` must be ok;
   - refused if `SenderFlag::isBlocked(email)`;
   - throttles: `sender-code:{ip}` 8/hour and `sender-code:{email}` 4/15 min ("Too many codes requested…");
   - creates `sender_verifications` (`email`, `code_hash = sha256(code . APP_KEY)`, `guest_token`, `expires_at` = now + `links.otp_ttl_minutes` (10), `ip`) and queues the `sender_code` email (`Notifier::senderCode`).
4. **Verify code** `verifySenderCode()`: latest unverified, unexpired row for that email; more than `links.otp_max_attempts` (5) wrong attempts or expired → "The code expired. Request a new one."; wrong code → attempts+1. On success: row `verified_at`, `Visitor::rememberVerifiedEmail()` (cookie `ss_sender`, 30 days), envelope `sender_email` + `sender_verified_at`, audit `sender_verified` (`method: email code`).
5. **Change email** `changeSenderEmail()`: for guests clears `sender_verified_at` and forgets the cookie.
6. **Send** `send()`: guests pass `passesBotCheck('send', 'send')` (already human → no widget), `sendProblems()` requires a verified sender email and a name. After sending, guests get the **manage link** email (`Notifier::manageLink`).

Signed-in users skip all of this: drafts are created with the account's name/email and `sender_verified_at = now()`.

## Magic "manage" link
- Built by `Notifier::manageLink($email)`: `URL::temporarySignedRoute('sender.magic', now()->addDays(links.manage_ttl_days = 7), ['email' => …])`, email type `manage_link` ("Manage your TayonSign documents").
- Sent: after every guest send; from the Documents page form (`Envelopes\Index::sendLink`: bot check, `EmailCheck`, `manage-link:{ip}` 5/hour, sent only when guest envelopes with that `sender_email` exist, same answer either way); from `/verify/{ID}` "email me a fresh link" when the email is the owner's.
- Opening `/sender/magic` (`PublicController::magic`, `signed` middleware):
  - signed in with a **different** account → toast "You are signed in with another account." and no change;
  - otherwise remembers the email in `ss_sender` and marks every guest envelope from that email with `sender_verified_at` (if not set), then redirects to `/documents` with "Email confirmed. These are your documents."
- "Forget this email" on the Documents page (`Envelopes\Index::forgetEmail`) deletes the `ss_sender` cookie.

## What a verified email grants
In that browser, for 30 days: every envelope with `user_id NULL`, `sender_email` = the email and `sender_verified_at` set (see `OwnedByVisitor`), in addition to envelopes created by the same `ss_guest` cookie.

## Claiming into an account
`GuestClaim::claim($user, $guestToken, $verifiedEmail)` on login and register:
- all guest envelopes of the browser's `ss_guest` token;
- plus, only if the verified email equals the account email, guest envelopes sent (and verified) from that email.
Claimed rows get `user_id` and lose `guest_token`. Tested in `EnvelopeFlowTest::test_registering_claims_guest_envelopes` and `test_guest_email_magic_link_gives_access_from_another_browser`.

## Tables
- `sender_verifications`: `email`, `code_hash`, `guest_token`, `attempts`, `expires_at`, `verified_at`, `ip`, timestamps.
- `envelopes.sender_email`, `sender_name`, `sender_verified_at`, `guest_token`, `user_id`.

## Config (`config/simplesign.php` → `links`)

| Key | Default | Meaning |
|---|---|---|
| `otp_ttl_minutes` | 10 | sender code (and signer code) lifetime |
| `otp_max_attempts` | 5 | wrong tries per code |
| `manage_ttl_days` | 7 | magic link lifetime |
| `sender_cookie_days` | 30 | `ss_sender` lifetime |

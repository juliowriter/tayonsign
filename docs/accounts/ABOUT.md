# Accounts and guests

What a visitor can do with and without a free account, and how a guest becomes an account holder. Accounts are optional; sending and signing never require one.

---

## Capabilities

| Capability | Guest (no account) | Account |
|---|---|---|
| Upload PDFs, prepare and save drafts | yes (owned by the `ss_guest` browser cookie) | yes (`user_id`) |
| Send for signature | yes, after confirming their email with a 6-digit code | yes (account email is the verified sender) |
| Human check (Turnstile) | once per browser session before the email code / send | passed at sign-up or sign-in; never asked again |
| See their documents | in this browser; on another device via the emailed magic "manage" link | on any device after sign-in |
| Templates (`/templates`, "save as template") | no | yes |
| Tayon CRM connection | no | yes (Integration Key per account) |
| Export everything (ZIP) | no | yes (Account → Export everything) |
| Velocity tier ([../security/ABUSE-PROTECTION.md](../security/ABUSE-PROTECTION.md)) | guest 20/h · 60/day | account 100/h · 500/day (Tayon-connected 300/2000) |
| Signing a document they received | always without an account | same |

Signers never need an account; they act through their personal link (see [../signing/INDEX.md](../signing/INDEX.md)).

## Identity model (short)
- Guest browser: `ss_guest` UUID cookie (2 years).
- Verified guest email: `ss_sender` cookie (30 days) after the code or magic link; envelopes with that `sender_email` and `sender_verified_at` belong to the browser too.
- Account: Laravel session; `users` row (`name`, `email` unique lowercase, `password` hashed, `is_admin`, `status active|blocked`, `locale`, `preferences` JSON, `last_login_at`, `last_login_ip`).
Full rules: [../security/ACCESS-CONTROL.md](../security/ACCESS-CONTROL.md).

## Guest → account
On register or login, `GuestClaim::claim()` moves the browser's guest envelopes (by `ss_guest`) and, when the verified email equals the account email, the guest envelopes sent from that email. See [GUEST-SENDERS.md](GUEST-SENDERS.md).

## Account → guest
Deleting the account keeps every envelope: they become guest-owned by the account's email (verified), reachable with a magic link. See [PROFILE.md](PROFILE.md).

## Where things live

| Concern | Code |
|---|---|
| Login / register / forgot / reset | `app/Livewire/Auth/*`, views `resources/views/livewire/auth/*`, layout `layouts.auth` |
| Guest sender verification | `Envelopes\Editor::requestSenderCode / verifySenderCode / changeSenderEmail` |
| Magic link | `Notifier::manageLink()`, `PublicController::magic`, `Envelopes\Index::sendLink` |
| Profile | `app/Livewire/Account/Profile.php`, view `livewire/account/profile.blade.php` |
| Identity helpers | `App\Support\Visitor`, `App\Support\GuestClaim`, `App\Models\Concerns\OwnedByVisitor` |
| Admin user management | `Admin\Users`, `Admin\UserShow` ([../admin/INDEX.md](../admin/INDEX.md)) |

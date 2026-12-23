# Account profile

The `/account` page (`App\Livewire\Account\Profile`, layout `layouts.app`, `auth` middleware): every action it offers, the "Export everything" ZIP and account deletion. Reference this when changing account settings or data-ownership behavior.

---

## Actions

| Method | Fields / validation | Effect |
|---|---|---|
| `saveProfile()` | `name` required\|max:120 · `email` required\|email\|max:190, unique (ignoring self), lowercased · `locale` in `SetLocale::LOCALES` (`en`, `pt_BR`, `es`) | saves name and locale, sets the session locale. A **changed email is not saved**: it starts the email change below. Toast "Saved" and reload, or "Saved. Enter the code we sent to …" |
| `confirmEmailChange()` | `emailCode` required\|digits:6 | checks the code; on success sets the new email, toast "Email changed" |
| `cancelEmailChange()` | — | forgets the pending change |
| `changePassword()` | `currentPassword` required (must match, else "The current password is not correct.") · `newPassword` required, min 8 | new password (hashed cast); toast "Password changed" |
| `removeConnection(int $id)` | own `tayon_connections` row only | deletes that Tayon CRM connection (confirm dialog). Connecting is done in the editor's Tayon panel ([../tayon-integration/INDEX.md](../tayon-integration/INDEX.md)) |
| `export()` | at most one export started per hour | creates an `exports` row and dispatches `ExportJob`; toast "Export started. We will email you a download link." |
| `deleteAccount()` | `deletePassword` required and correct | see below |

The page also lists the account's Tayon connections (by label) and the last 3 exports with their status.

## Changing the account email
The account email is the sender address of every envelope the account sends, so a new one must be proven, like a guest's:
1. `startEmailChange()` (from `saveProfile`) runs `EmailCheck::check()` (Tayon validator; rejects bad addresses with the usual message), limits to **3 codes per hour per user** (`email-change:{user id}`), and emails a 6-digit code to the **new** address (`Notifier::emailChangeCode`).
2. The pending change lives in the session key `ss_email_change` (`user`, `email`, hashed code, `tries`, `expires` = now + `links.otp_ttl_minutes`, 10 min). `pendingEmail` shows the code form on the page.
3. `confirmEmailChange()`: expired, other user or **5 wrong tries** → "This code has expired. Request a new one."; wrong code → "That code is not correct."; an address taken meanwhile → "This email is already used by another account."; otherwise the email changes.

## Export everything
- `App\Jobs\ExportJob` builds a ZIP over every non-purged envelope of the user, one folder per envelope (`YYYY-MM-DD <title> <verification ID or uuid prefix>`):
  - completed: `signed.pdf` (sealed), `certificate-of-completion.pdf`;
  - `original/<name>.pdf` for each document still stored;
  - `audit-trail.json` (same content as the owner's audit download, `FileController::auditJsonFor`);
  - root `index.json` (export time, account email, envelope list with verify URLs) and `README.txt`.
- The ZIP is encrypted into the vault at `exports/{uuid}.zip`; the row becomes `ready` with `bytes`, `envelopes`, `expires_at` = now + `retention.export_ttl_days` (7). `Notifier::exportReady()` emails the link. On failure the row is `failed`.
- Download: `GET /account/export/{uuid}` (`FileController::export`): own, `ready` rows only; 410 after expiry. Expired exports are removed by `simplesign:retention`.

## Delete account
1. Password check.
2. Every envelope of the user becomes guest-owned **by email**: `user_id = NULL`, `guest_token = NULL`, `sender_email` = account email, `sender_verified_at = now()`. Signed records outlive the account and can be reopened with a magic link to that address; verification pages keep working.
3. Every template is deleted through `App\Services\Templates::delete()` (removes its vault files).
4. Logout, `users` row deleted (cascades: `tayon_connections`, `exports`), session invalidated, redirect home.

## Locale
`users.locale` is set at registration (current locale), changed here or by the `/locale/{locale}` switcher when signed in; applied to the session at login. Envelope emails use the envelope's own `locale` (set from the sender's locale when the draft is created), not `users.locale`.

## Not on this page
- Saved signatures: signers adopt a signature per document in `Sign\Session` (the unused `saved_signatures` table was dropped).
- Two-factor authentication: not implemented.

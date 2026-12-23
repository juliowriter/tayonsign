# Access control

Who may open what: envelope ownership for accounts, guest browsers and verified guest emails, signer link tokens, signed URLs, admin access and break-glass. Reference this before adding any route, download or Livewire action that touches an envelope.

---

## Identities

| Identity | How it is established | Code |
|---|---|---|
| Account | Laravel session (`auth()->id()`) | `Visitor::userId()` |
| Guest browser | `ss_guest` cookie: a UUID, set on first request, **2 years**, `httpOnly`, `SameSite=Lax`, **not encrypted** (excluded in `bootstrap/app.php` `encryptCookies(except: ['ss_guest'])`) | `EnsureGuestToken` middleware → `Visitor::guestToken()` |
| Verified guest email | `ss_sender` cookie: `"email|expiry_unix"`, encrypted by Laravel, `httpOnly`, `SameSite=Lax`, lifetime `simplesign.links.sender_cookie_days` (**30 days**). Set after the 6-digit sender code or the magic link | `Visitor::rememberVerifiedEmail()`, `verifiedEmail()`, `forgetVerifiedEmail()` |
| Signer | 48-char random token in `/s/{token}`; only `sha256(token)` is stored in `recipients.token_hash`; the invite in `email_log` is encrypted and redacted after delivery | `Recipient::issueToken()`, `Recipient::findByToken()` (rejects tokens shorter than 32 chars) |
| Participant (download link) | Laravel temporary signed URL `/d/{recipient}/{file}` | route middleware `signed` |
| Admin | `users.is_admin = 1` | `AdminOnly` middleware (alias `admin`), aborts **404** |

`EnsureGuestToken` calls `Visitor::reset()` first on every request, so identity never leaks between requests in long-running workers or tests.

## Envelope ownership (`App\Models\Concerns\OwnedByVisitor`)

`Envelope` uses the trait with `protected bool $senderEmailOwnership = true`.

| Visitor | Owns an envelope when |
|---|---|
| Signed in | `envelopes.user_id = auth()->id()` (nothing else counts, not even a matching email) |
| Guest | `user_id IS NULL` **and** (`guest_token = ss_guest` **or** (`sender_email = ss_sender email` **and** `sender_verified_at IS NOT NULL`)) |

- `scopeOwnedByVisitor()` for lists (`Envelopes\Index`), `isOwnedByVisitor()` for single records (uses `hash_equals`).
- `fillOwner()` on create: `user_id` for accounts, else `guest_token`.
- Every owner entry point checks it and answers **404** for non-owners: `Envelopes\Editor::mount` (also 404 when purged), `Envelopes\Show::mount`, `UploadController::add`, `FileController::ownerDocument/ownerDownload`.
- Purged envelopes answer **410** on file routes (`abort_if($e->isPurged(), 410)`), except the owner's audit JSON, which is kept with the tombstone.

## Claiming guest data (`App\Support\GuestClaim::claim`)

Called by `Auth\Login::authenticate` and `Auth\Register::register` with the guest token and verified email read **before** the login:
1. Envelopes with `user_id NULL` and `guest_token = <cookie>` → moved to the account (`guest_token` cleared).
2. If the `ss_sender` email equals the account's email: envelopes with `user_id NULL`, that `sender_email` and `sender_verified_at` set → moved too.

Register shows "Your N document(s) are now saved in your account" and redirects to `/documents` when anything was claimed.
An account's email is its sender address, so changing it requires a 6-digit code sent to the new address (`Account\Profile::confirmEmailChange`, see [../accounts/PROFILE.md](../accounts/PROFILE.md)).

Account deletion reverses this: envelopes become guest-owned by email (`sender_email` = account email, verified), so they stay reachable via a magic link (see [../accounts/PROFILE.md](../accounts/PROFILE.md)).

## Signer links
- Issued by `Recipient::issueToken()` (`Str::random(48)`); the raw token exists only in the email and the URL.
- **One live link per signer:** a reminder issues a new token (old link stops working); "Sign now" by a sender who is also a signer (`Envelopes\Show`) re-issues it too; void and expiry clear the links.
- `Sign\Session::recipient()` and `FileController::recipient()` resolve the token and require `role = signer`, else 404.
- Optional per-signer access code (`recipients.auth = email_otp`): 6 digits, `recipient_otps`, TTL `links.otp_ttl_minutes` (10), `links.otp_max_attempts` (5), max 5 code emails/hour per signer (`sign-otp:{id}`). Passing sets session key `ss_otp_{recipient_id}`, so the code is per browser session. Events `otp_sent`, `otp_failed`, `otp_verified`.
- Signer file routes allow only envelopes in `sent`/`completed`; the signer's own completed copy is downloadable for `links.download_ttl_days` (7) after completion.

## Signed URLs (Laravel `URL::temporarySignedRoute`)

| Route | Purpose | TTL |
|---|---|---|
| `/d/{recipient}/{file}` (`final`, `certificate`) | participant download link in completion / copy emails | `links.download_ttl_days` = 7 days |
| `/sender/magic?email=` | guest "manage my documents" link | `links.manage_ttl_days` = 7 days |
| `/report/{recipient}`, `/unsubscribe/{recipient}` | abuse report / opt-out links in emails | as issued in the email |

Signed URLs include the host in the signature; `LegacyHostRedirect` never redirects URLs carrying `?signature=` so they keep validating on the host they were issued for.
"Email me a fresh link" on `/verify/{ID}` (`VerifyController::requestCopy`, 5/hour per IP) sends a new participant link only to a participant's email, a manage link to the owner, and always shows the same answer.

## Account-only areas
- `auth` middleware: `/account`, `/account/export/{uuid}` (also `where user_id = auth()->id()` and `status = ready`, 410 after expiry), `/templates`.
- Some Livewire actions also `abort_unless(auth()->check(), 403)` (Editor "save as template", Show owner actions that need an account).

## Admins
- `/admin/*` = `auth` + `admin` middleware; non-admins get 404.
- **Metadata only.** Content needs break-glass: `EnvelopeShow::openFile` (reason ≥ 10 characters) stores a one-time session grant, then `GET /admin/envelopes/{id}/file/{final|certificate|<document uuid>}?grant=…` (`AdminFileController::show`) streams the file (422 without a valid grant, 410 if purged). The reason never travels in a URL. It writes `AdminAction::log('envelope.file_access', …)` **and** an `admin_access` audit event (actor `admin`, "administrator #id") visible to the owner. See [../admin/INDEX.md](../admin/INDEX.md).
- `simplesign:make-admin {email}` creates or promotes an admin.

## Blocking
- `users.status = blocked`: `EnsureNotBlocked` (web group) logs the user out on the next request and redirects to login with an error; `Login` refuses blocked accounts; forgot-password sends nothing to them.
- `sender_flags` (`blocked`/`trusted`) per email: see [ABUSE-PROTECTION.md](ABUSE-PROTECTION.md).

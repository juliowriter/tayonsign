# Accounts

Optional user accounts and guest senders: what each can do, authentication pages, guest email verification and magic links, and the account profile.

## Documents

| Document | Description |
|----------|-------------|
| [ABOUT.md](ABOUT.md) | Guest vs account capability table, identity model summary, guest → account claim, account → guest on deletion, where the code lives |
| [AUTHENTICATION.md](AUTHENTICATION.md) | Login, Register, the Tayon launch (`/tayon/connect`, confirm-once `/tayon/link`), ForgotPassword, ResetPassword components: routes, fields, validation, bot check, throttles, reset email (queued via Notifier, 60-min token), reset throttle, blocked accounts, `simplesign:make-admin` |
| [GUEST-SENDERS.md](GUEST-SENDERS.md) | Guest sender 6-digit code (`requestSenderCode`/`verifySenderCode`), `ss_sender` cookie, magic manage link `/sender/magic`, Documents page link form, `GuestClaim` rules, `sender_verifications` table, `links.*` config |
| [PROFILE.md](PROFILE.md) | `/account` actions: profile/locale, password change, Tayon connection removal, Export everything (`ExportJob` ZIP layout, download, expiry), account deletion (envelopes kept by email), email change confirmed with a 6-digit code |

Ownership and security rules behind all of this: [../security/ACCESS-CONTROL.md](../security/ACCESS-CONTROL.md).

## Quick Reference
- Guests send after a 6-digit email code (10 min, 5 attempts); the verified email is remembered 30 days (`ss_sender`).
- Magic manage link: signed, 7 days, emailed after every guest send.
- Throttles: login 6 fails/5 min per IP+email; register 5/h per IP; forgot 5/h per IP; sender code 8/h per IP + 4/15 min per email.
- Passwords: min 8 chars; reset tokens expire in 60 min.
- Make an admin: `php artisan simplesign:make-admin email@example.com`.

# Authentication

Sign in, create account, the Tayon launch, forgot password and reset password: Livewire components, fields, validation, bot checks, throttles and the reset email. Reference this when changing any auth page or login behavior.

---

## Routes

| Route | Name | Component | Middleware |
|---|---|---|---|
| `GET /login` | `login` | `App\Livewire\Auth\Login` | `guest` |
| `GET /register` | `register` | `App\Livewire\Auth\Register` | `guest` |
| `GET /forgot-password` | `password.request` | `App\Livewire\Auth\ForgotPassword` | `guest` |
| `GET /reset-password/{token}?email=` | `password.reset` | `App\Livewire\Auth\ResetPassword` | `guest` |
| `POST /logout` | `logout` | closure: logout, invalidate session, regenerate CSRF, redirect `home` | `auth` |

All four components use `#[Layout('layouts.auth')]`. Signed-in users hitting `guest` routes are redirected to the home page (`redirectUsersTo` → `Seo::url('home')`); guests hitting `auth` routes go to `login`. Login/register/forgot pages are `noindex, follow`.

## Login (`authenticate()`)
Fields: `email`, `password`, `remember` (default **true**).
1. Validate `email` required|email, `password` required.
2. `passesBotCheck('login')` (honeypot, ≥ 2 s, Turnstile unless already human this session).
3. Throttle key `login:{ip}|{email}`: 6 failed attempts, then locked for the rest of the 300 s window ("Too many attempts. Try again in N seconds."). Cleared on success.
4. Capture `Visitor::guestToken()` and `Visitor::verifiedEmail()` **before** logging in.
5. `Auth::attempt` with the lowercased, trimmed email. Failure → "These credentials do not match our records."
6. Blocked account → logout + "This account has been blocked…".
7. `session()->regenerate()`, store `last_login_at` / `last_login_ip`, apply `users.locale` to the session.
8. `GuestClaim::claim($user, $guest, $verified)`; `redirectIntended(home)`.

## Register (`register()`)
Fields: `name`, `email`, `password`.
1. Email lowercased/trimmed; validate `name` required|max:120, `email` required|email|max:190|unique:users, `password` required, min 8 (`Password::min(8)`).
2. `passesBotCheck('register')`.
3. `EmailCheck::check()` (Tayon validator): bad / disposable / typo addresses rejected with a translated message and "Did you mean …?".
4. Throttle `register:{ip}`: 5 per hour.
5. Create the user (`locale` = current app locale), `Auth::login($user, remember: true)`, regenerate session, store last login.
6. `GuestClaim::claim()`; toast "Welcome! Your N document(s) are now saved in your account." and redirect to `/documents` when something was claimed, else "Welcome! Your account is ready." and home.
No email-verification step for accounts (`email_verified_at` stays null); the validator is the check.

## Tayon launch (third way in)
Tayon → Apps → **Doc Sign** redirects to `GET /tayon/connect?code=` (public, no Turnstile, 30/min per IP). The code is exchanged server to server for the Tayon profile and an Integration Key, then:
1. A different signed-in user is logged out first.
2. `users.tayon_account_uid` matches → logged in. No user with that email → **created** (`created_via = tayon`, name from Tayon, Tayon's locale, random 40-char password, **no** `EmailCheck`: Tayon already validated the address).
3. An existing, unlinked account with that email must **confirm once** on `/tayon/link` (`Auth\TayonLink`): its password (login throttle) or an emailed link that works only in the same browser session (`tayon.link.confirm`, 30 min). Cancel leaves both accounts untouched.
4. Blocked and admin accounts are never logged in this way.
5. Remember-me on, session regenerated, `GuestClaim::claim()`, the automatic Tayon connection saved, toast "Connected to Tayon as :email.".

Accounts created this way can set a real password with "Forgot password?". Full flow: [../tayon-integration/LAUNCH.md](../tayon-integration/LAUNCH.md).

## Forgot password (`send()`)
Field: `email`.
1. `passesBotCheck('forgot')`, validate email.
2. Throttle `forgot:{ip}`: 5 per hour.
3. If an active (not blocked) user has that email: `Password::broker()->createToken($user)`, URL `route('password.reset', [token, email])`, queued through `Notifier::passwordReset()` (type `password_reset`, logged in `email_log`, retried like every email; the link is redacted from the log once delivered), subject "Reset your TayonSign password", layout `emails.message`, in the user's locale.
4. Always shows the same "sent" state, whether or not the account exists (no account enumeration).

Tokens live in `password_reset_tokens`; they expire after **60 minutes** (`config/auth.php` `passwords.users.expire`).

## Reset password (`save()`)
`#[Locked] token` from the URL, `email` prefilled from `?email=`.
1. Validate `email` required|email, `password` required, min 8.
2. Throttle `reset:{ip}`: 10 attempts per hour ("Too many attempts…").
3. `Password::broker()->reset()`: sets the new password and clears the remember token.
4. Invalid/expired → "This reset link is invalid or has expired." Success → flash "Password changed. You can sign in now." and redirect to `login`.
No Turnstile here; the emailed token is the proof and the throttle stops hammering.

## Bot protection on these forms
`<x-bot-protection action="login|register|forgot" />` sits above the submit button. The JS submit gate holds a click made before Cloudflare answers and re-submits automatically. Details: [../security/ABUSE-PROTECTION.md](../security/ABUSE-PROTECTION.md).

## Blocked accounts
`users.status = 'blocked'` (Admin → Users, or blocking a sender from an envelope). `EnsureNotBlocked` logs them out on their next request; login and password reset emails are refused.

## Admins
`php artisan simplesign:make-admin you@example.com [--name=] [--password=]` creates the user (printing a generated 16-char password if none given) or promotes an existing one, and sets `status = active`.

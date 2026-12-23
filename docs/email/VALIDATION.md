# Email address validation

How sender, account and recipient email addresses are checked against Tayon's validator, cached in `email_checks`, and shown to the user with a "Did you mean…?" suggestion. Read it before touching any email input.

---

## Components

| Piece | File | Role |
|---|---|---|
| `App\Support\EmailCheck::check($email)` | `app/Support/EmailCheck.php` | The only entry point. Syntax pre-check, cache, rate limit, calls the validator, returns a UI-ready verdict |
| `App\Services\Tayon\EmailValidator` | interface | `check(string $email): array{result: 'valid'|'bad', reason, suggestion, fail_open}` |
| `ContactApiEmailValidator` | `app/Services/Tayon/` | Real client: `POST {TAYON_API_URL}/api/validate-email` |
| `FakeEmailValidator` | `app/Services/Tayon/` | Local stand-in (dev/tests) |
| `App\Models\EmailCheck` | `app/Models/EmailCheck.php` | Table `email_checks` (no timestamps; casts `checked_at` datetime, `fail_open` bool) |
| Binding | `AppServiceProvider::register` | `services.tayon.validate_fake` ? `FakeEmailValidator` : `ContactApiEmailValidator(api_url, validate_token)` |

## Configuration (`config/services.php` → `tayon`)

| Key | Env | Default |
|---|---|---|
| `api_url` | `TAYON_API_URL` | set in `config/services.php` |
| `validate_token` | `TAYON_VALIDATE_EMAIL_TOKEN` | — (a Tayon Integration Key) |
| `validate_fake` | `TAYON_VALIDATE_EMAIL_FAKE` | `false` |

Each real lookup costs the Tayon account that owns the key **1 `email_validation` credit** (charged when a verdict exists). Without a token every address passes.

## `EmailCheck::check()` algorithm

1. Lower-case + trim. `filter_var(FILTER_VALIDATE_EMAIL)` fails or length > 190 → `bad` / `invalid syntax` (no API call).
2. Cached row in `email_checks` still fresh → return it. Freshness: **fail-open rows 1 h**, `valid` **720 h (30 days)**, `bad` **168 h (7 days)**.
3. Rate limit `emailcheck:{ip}` (or `emailcheck:cli`): more than **60 fresh lookups per minute** → returns `valid` without calling the API (protects the credit budget).
4. Calls the validator, `updateOrCreate` the row (`result`, `reason`, `suggestion`, `fail_open`, `checked_at`).
5. Converts to `{ok, reason, suggestion, message}`.

## Real client (`ContactApiEmailValidator`)

```http
POST {TAYON_API_URL}/api/validate-email
Authorization: Bearer <TAYON_VALIDATE_EMAIL_TOKEN>
{"email":"maria@gamil.com"}

200 {"success":true,"data":{"result":"bad","reason":"typo domain","suggestion":"maria@gmail.com"}}
```

- Timeout 12 s. The service checks syntax, typo and disposable domains, mail servers and known bad addresses.
- **Fails open:** no token, non-2xx (including 429), non-JSON, `success != true` or an exception → `valid` with `fail_open: true`, logged as `validate-email failed open: …`. Admin → System health turns red when ≥10 fail-open checks happen in 24 h.

## Fake client (`FakeEmailValidator`)

| Input | Verdict |
|---|---|
| Bad syntax | `bad`, `invalid syntax` |
| Domain `gamil.com`, `gmial.com`, `gmail.con`, `hotmial.com`, `yaho.com`, `outlok.com` | `bad`, `typo domain`, suggestion with the corrected domain |
| `mailinator.com`, `guerrillamail.com`, `10minutemail.com`, `tempmail.com`, `yopmail.com`, `trashmail.com` (or subdomains) | `bad`, `disposable email` |
| Domain ending `.invalid` or local part `bounce` | `bad`, `invalid mx server` |
| Anything else | `valid` |

Tests run with the fake.

## Messages shown to users

| `reason` | Message (translated) |
|---|---|
| `typo domain` | "This email address looks mistyped." |
| `disposable email` | "Temporary email addresses are not accepted. Please use a permanent address." |
| anything else | "This email address does not seem to exist. Please check it." |
| + suggestion | appended " Did you mean :s?" |

## Where it is applied

| Place | Method | On `bad` |
|---|---|---|
| Account registration | `Livewire\Auth\Register` (after validation + bot check) | Error on `email` |
| Guest sender verification | `Envelopes\Editor::requestSenderCode` | Error on `senderEmail`; no code sent |
| Recipients (manual, template roles, Tayon contacts) | `Envelopes\Editor` recipient save loop | Error on `recipients.{i}.email`; `recipients[i].suggestion` set so the editor shows a "Use ‹suggestion›" link (`useSuggestion($i)`) that fills the address |
| "Email me a link" on `/documents` | `Envelopes\Index::sendLink` | Generic "Enter a valid email address." |

Not checked: login, forgot password, verify-page copy requests (they only match existing addresses).

## Schema `email_checks`

| Column | Type | Notes |
|---|---|---|
| `id` | bigint | |
| `email` | varchar(190) unique | lower-case |
| `result` | varchar(8) | `valid` \| `bad` |
| `reason` | varchar(60) null | validator reason |
| `suggestion` | varchar(190) null | did-you-mean address |
| `fail_open` | bool | true = API unavailable, cached 1 h only |
| `checked_at` | timestamp | freshness base |

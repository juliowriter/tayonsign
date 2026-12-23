# Signing: the signer journey

This page walks through what happens for one signer, from the email link to the "signed" page. Signers never need an account. Read it before changing anything under `/s/{token}`, the signer emails, or routing.

---

## Steps at a glance

| # | Step | Where | Recorded as |
|---|------|-------|-------------|
| 1 | Invitation email with a personal link `/s/{token}` | `EnvelopeService::inviteNext` → `Notifier::invite` | `invitation_sent` (`reminder_sent` for reminders) |
| 2 | Optional access code (email OTP) | `Sign\Session::sendOtp` / `verifyOtp` | `otp_sent`, `otp_failed`, `otp_verified` |
| 3 | Document opened | `EnvelopeService::recordView` (on every page load once the OTP has passed) | `document_viewed` (with the document hashes) |
| 4 | ESIGN/UETA consent to the versioned disclosure | `Sign\Session::consent` → `EnvelopeService::consent` | `consent_given` |
| 5 | Fill fields; adopt a signature and/or initials (typed, drawn or uploaded) | `ssSigner` (JS) → `Sign\Session::adopt` → `EnvelopeService::adopt` | `signature_adopted` / `initials_adopted` |
| 6 | Finish: a confirmation dialog states the intent to sign | `ssSigner.finish` → `Sign\Session::finish` → `EnvelopeService::finishSigning` | `signed` (with the intent text, the values hash and the document hashes) |
| 7 | Next signers are invited, or the envelope is finalized | `inviteNext` or `FinalizeEnvelopeJob` | see [evidence/FINALIZATION.md](../evidence/FINALIZATION.md) |
| — | Decline (available on the consent and signing steps) | `Sign\Session::decline` → `EnvelopeService::decline` | `declined` (closes the envelope for everyone) |

## The signing link
- `Recipient::issueToken()` generates `Str::random(48)` and stores only `sha256(token)` in `recipients.token_hash`. `Recipient::findByToken()` rejects tokens shorter than 32 characters.
- **Only the newest link works.** These all issue a new token and invalidate the old one:
  - a reminder (`EnvelopeService::remind`, automatic or from the sender dashboard);
  - the sender's own "Sign now" button (`Envelopes\Show::signNow`).
- Void and expiry set every `token_hash` of the envelope to NULL.
- **After signing** the token is kept. The signer can come back and download the completed files for `links.download_ttl_days` (7) after completion; see [DOWNLOADS.md](DOWNLOADS.md).
- **Unknown or replaced tokens**, and tokens of a CC recipient, render `livewire/sign/invalid.blade.php` ("This signing link is not valid"). The page explains that a newer email may have replaced the link.
- **Rate limit:** the routes are under `throttle:sign` (120/min per IP).

## Access code (optional, per signer)
- **When it applies:** the sender sets `recipients.auth = 'email_otp'` in the editor. The default is `link`, meaning the email link alone.
- **Sending:** "Email me a code" sends a 6-digit code (`random_int(100000, 999999)`).
  - It is stored as `sha256(code . APP_KEY)` in `recipient_otps` and is valid for `links.otp_ttl_minutes` (10).
  - Requesting a new code marks every unused older code as used.
  - At most 5 codes per hour per recipient (`RateLimiter` key `sign-otp:{id}`).
- **Checking:** at most `links.otp_max_attempts` (5) wrong tries per code; each wrong try is `otp_failed`. A correct code:
  - marks the code used;
  - sets session key `ss_otp_{recipient id}` = true, so the check is per browser session;
  - sets `recipients.otp_verified_at` the first time;
  - records `otp_verified` and then `document_viewed`.

## Consent
- The page shows the sender (name and email), the title, the sender's message, and the current disclosure for the **envelope's locale**: `Disclosure::current($envelope->locale)`, which falls back to `en`.
- **Agreeing:** the signer must tick the box ("I agree to use electronic records and signatures for this document, and I have read the Electronic Records and Signature Disclosure.").
- `consented_at` and `disclosure_id` are stored on the recipient. The `consent_given` payload has `disclosure_id`, `disclosure_version`, `locale`, `disclosure_sha256` and the exact statement.
- A "Decline to sign, or ask for a paper copy" panel (`livewire/sign/partials/decline.blade.php`) is on this step and the signing step. See [CONSENT-DISCLOSURE.md](CONSENT-DISCLOSURE.md).

## Fields and signature adoption
- The page renders every PDF page with pdf.js and overlays only **this signer's** fields, using the normalized x/y/w/h (0–1) for each field.
- **Field behaviour:**

| Type | Signer input | Value stored at Finish |
|------|--------------|------------------------|
| `signature`, `initials` | Click opens the adopt modal; once adopted, a click places or removes the mark | `adopted` (only if a `signatures` row of that kind exists) |
| `date` | Read-only, prefilled | Server date at Finish, UTC, `m/d/Y` (en) or `d/m/Y` (pt_BR, es), or `options.format` |
| `name`, `email` | Read-only, prefilled | `recipients.name` / `recipients.email` (server value, not the browser's) |
| `company` | Editable text, prefilled with `recipients.company` | Typed value, or the recipient's company when empty |
| `text` | Free text (max 1000) | Trimmed text |
| `checkbox` | Toggle | `1` or empty |
| `dropdown`, `radio` | Select from `options.choices` | The choice, only if it is one of the choices |

- **The adopt modal** has three tabs:
  - **Type:** the name or initials, in one of 4 self-hosted fonts: `dancing-script`, `great-vibes`, `caveat`, `homemade-apple`. Any other font name is stored as NULL. Rendered to PNG in the browser.
  - **Draw:** `signature_pad` from `public/plugins/signature-pad`.
  - **Upload:** PNG, JPEG or WEBP under 4 MB. The browser scales it, turns white paper (luminance > 215) transparent and crops it.
- **The PNG is sent to `Sign\Session::adopt`.** `EnvelopeService::cleanPng` then:
  - accepts ≤ 800 KB PNG only;
  - checks the size is 20×10 to 2000×1000 px;
  - re-encodes it with GD, which drops metadata.
- It is stored in the vault at `{envelope uuid}/sig/{recipient uuid}-{kind}-{rand}.png`, with its sha256 in `signatures`.
- **Rate limit:** 30 adoptions per 10 minutes per recipient (`adopt:{id}`).
- Above the button: "By selecting Adopt and sign, I agree that this mark is my electronic signature (or initials) and that it is as valid as my handwritten signature for this document."
- **Re-adopting** adds a new row. Stamping and the certificate always use the newest row of each kind.

## Finish (intent)
- Finish is blocked in the browser while required fields remain; "Next field" scrolls to the first missing one.
- **A SweetAlert dialog confirms intent:** "By selecting Finish, I am signing “:title” electronically. I agree that my electronic signature is the legal equivalent of my handwritten signature on this document."
- `finishSigning` re-validates everything server-side:
  - the envelope is open (`status = sent`);
  - the recipient is `sent` or `viewed`;
  - consent was given;
  - required fields are filled.
- **In one transaction it:**
  - writes `fields.value` and `filled_at`;
  - sets the recipient to `signed`, with `signed_at`, `sign_ip` and `sign_user_agent`;
  - records `signed`. The payload has the field count, `values_sha256` = sha256 of the JSON of the values, the intent text, and the document names and hashes.
- **After the transaction:** `Notifier::signerCompleted` emails the sender. If every signer has signed, `FinalizeEnvelopeJob` is dispatched; otherwise `inviteNext`.
- The browser reloads to show the "signed" state: a thank-you, plus download buttons once the envelope is completed.

## Decline
- Needs a reason (2–1000 characters) and a browser confirm.
- `EnvelopeService::decline`:
  - sets the recipient to `declined` (`declined_at`, `decline_reason`);
  - sets the **envelope** to `declined`;
  - records `declined` with the reason;
  - emails everyone (`Notifier::declined`).
- Nobody can sign afterwards.

## Routing: sequential vs parallel
- `envelopes.routing` is `parallel` by default (migration `2026_11_21_000100_default_routing_parallel`) or `sequential`.
- **Parallel:** every `pending` signer is invited at send time.
- **Sequential:** only `pending` signers with `routing_order == Envelope::currentRoutingOrder()` are invited. That is the lowest order that has an unsigned signer. Signers who share an order are invited together. `inviteNext` never jumps ahead while an earlier order has an unsigned signer.
- **CC recipients** (`role = cc`) get `status = cc` and a notice at send time (`Notifier::ccNotice`, `cc_notified`). They never sign, and their token is not valid on `/s/`.

## Page states (`Sign\Session::render`)
| State | When | Shows |
|-------|------|-------|
| `signed` | recipient signed | thanks; final PDF + certificate buttons and verify URL when completed |
| `declined` | recipient declined or envelope declined | "This request was declined" |
| `held` | envelope held for abuse review | "Temporarily unavailable" |
| `closed` | voided, expired or any status other than `sent` | "expired" or "cancelled" |
| `otp` | access code required and not yet given in this session | code request / entry |
| `consent` | not consented | disclosure + checkbox |
| `sign` | otherwise | the document with fields |

## Sender who also signs
- **Adding themselves:** in the editor, "I am signing too" (`Envelopes\Editor::addMe`) adds the sender as a signer.
- **Their turn:** on the envelope page (`Envelopes\Show`), if a signer's email equals the owner's verified email (the account email, or a guest email with `sender_verified_at`), a **Sign now** button appears when it is their turn.
- **What Sign now does:** `signNow` issues a fresh token, which replaces the emailed link, and records `link_reissued` (`via: sender dashboard (email already verified)`). It then redirects to `/s/{token}`.
- **Before their turn:** a note says "You are signer :n of :t…" and the button only shows a toast.
- Covered by `tests/Feature/SenderSignsTest.php`.

## Layout
`layouts/sign.blade.php` is a minimal page: brand, "Secure signing", locale links, theme toggle, and a footer with the disclaimer, disclosure, Service Terms and Privacy links. It loads no navbar and no Turnstile; **Turnstile is never used on signing**. The signer UI JavaScript is `ssSigner` in `public/js/simplesign.js`.

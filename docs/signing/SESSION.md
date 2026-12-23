# Sign\Session component reference

Reference for `app/Livewire/Sign/Session.php`, its views and the `ssSigner` Alpine component. Use it when you edit the signer page code; for the overall flow see [ABOUT.md](ABOUT.md).

---

## Route and layout
| Item | Value |
|------|-------|
| Route | `GET /s/{token}` → `sign.show` (middleware `throttle:sign`) |
| Layout | `#[Layout('layouts.sign')]` |
| Views | `livewire/sign/session.blade.php`, `livewire/sign/invalid.blade.php`, `livewire/sign/partials/decline.blade.php` |
| Assets | `partials.pdf-assets` (pdf.js), `plugins/signature-pad/signature_pad.umd.min.js`, `public/js/simplesign.js` (`ssSigner`) |

## Public properties
| Property | Type | Notes |
|----------|------|-------|
| `$token` | string, `#[Locked]` | raw signing token from the URL; the browser cannot change it |
| `$otp` | string | access code entry |
| `$otpSent` | bool | switches the OTP card from "Email me a code" to the code form |
| `$agree` | bool | consent checkbox |
| `$declineReason` | string | decline form |

## Methods
| Method | Called from | Guards | Effect |
|--------|-------------|--------|--------|
| `mount(token, EnvelopeService)` | page load | recipient exists and is a signer, envelope `sent`, recipient `sent`/`viewed`, OTP passed | `recordView` → `document_viewed` (on every load) |
| `recipient(bool $fail = true)` *(protected)* | every method | `Recipient::findByToken` + `isSigner()` | 404 when missing (or null with `$fail = false`) |
| `otpPassed(Recipient)` *(protected)* | most methods | — | true when `auth !== 'email_otp'` or session `ss_otp_{id}` is true |
| `sendOtp(Notifier, AuditLog)` | "Email me a code" / "Send a new code" | 5 per hour (`sign-otp:{id}`) | invalidates unused codes, creates `RecipientOtp` (hash of code + APP_KEY, TTL `links.otp_ttl_minutes`), `Notifier::recipientCode`, `otp_sent` (`to` = masked email) |
| `verifyOtp(AuditLog, EnvelopeService)` | code form submit | latest unused, unexpired code with attempts below `links.otp_max_attempts` | wrong code: `attempts++`, `otp_failed`; right code: mark used, session flag, `otp_verified_at`, `otp_verified` (`method: email`), `recordView` |
| `consent(EnvelopeService)` | consent form | OTP passed, envelope open; `agree` must be true (error key `agree`) | `EnvelopeService::consent($r, Disclosure::current($envelope->locale))` |
| `adopt(kind, method, data, typed?, font?)` → `array` | `ssSigner.adopt()` via `$wire` | OTP passed, consented, open, not yet signed; 30 per 10 min (`adopt:{id}`) | `EnvelopeService::adopt`; font is kept only if in the 4 allowed names. Returns `['ok' => bool, 'error' => ?string]` |
| `finish(array $values, EnvelopeService)` → `array` | `ssSigner.finish()` after the confirm dialog | OTP passed | `EnvelopeService::finishSigning` (server-side validation). Returns `['errors' => [...]]` (empty = signed) |
| `decline(EnvelopeService)` | decline form | OTP passed; `declineReason` required, 2–1000 characters | `EnvelopeService::decline` |
| `render()` | every render | — | computes `$state` and the data below |

## Data passed to the view
| Key | When | Content |
|-----|------|---------|
| `recipient`, `envelope`, `state` | always | envelope loaded with documents, fields, signatures, recipients |
| `disclosure` | `consent` | `Disclosure::current($envelope->locale)` |
| `docs` | `sign` | `[uuid, name, pages, sizes, url]`, where `url` = `route('sign.document', [token, doc uuid])` |
| `fields` | `sign` | this signer's fields: `uuid, type, page, x, y, w, h, required, label, choices, doc, auto, prefill`. `auto` is true for date/name/email |
| `adopted` | `sign` | `{signature|initials: data:image/png;base64,…}`: the newest adopted images, decrypted from the vault |
| `initials` | `sign` | first letter of up to 3 name parts, uppercased |

States are explained in [ABOUT.md](ABOUT.md#page-states-signsessionrender).

## `ssSigner` (public/js/simplesign.js)
| Member | Purpose |
|--------|---------|
| `init` | prefills `values` from `prefill`, renders the pages (`renderPages`) |
| `pageFields`, `style` | position fields as percentages over the page canvas |
| `isDone(f)`, `remaining()`, `nextField()` | required-field progress and "Next field" scroll/focus |
| `clickSig(f)` | toggles an already adopted mark on a field, or opens the pad |
| `toggle(f)` | checkbox |
| `openPad(kind, f)`, `initDraw()` | adopt modal; HiDPI canvas for `SignaturePad` (pen `#1b2a6b`) |
| `fontFamily(k)` | maps font keys to the `@font-face` names `SS Dancing`, `SS Vibes`, `SS Caveat`, `SS Apple` |
| `typedPng()` | draws the typed text on a canvas (900×240, or 300×240 for initials), shrinking the font to fit |
| `uploadPick(file)` | type/size check, scale to ≤ 900×300, white → transparent |
| `trim(canvas)` | crops transparent margins (8 px padding), returns a PNG data URL |
| `adopt()` | sends the PNG to `$wire.adopt`, stores it in `adopted`, fills the pending field |
| `finish()` | confirm dialog (accepts the old SweetAlert2 `{value: true}` result as well as `isConfirmed`), `$wire.finish(values)`, then reloads the page on success or shows the errors at the top |

The signing area is `wire:ignore`d, so the server never re-renders it while the signer is working; a successful Finish triggers a full page reload instead.

## Errors and messages
| Error key / return | Message |
|--------------------|---------|
| `otp` | "Too many codes requested…", "The code expired. Request a new one.", "That code is not right…" |
| `agree` | "Please tick the box to agree to sign electronically, or decline below." |
| `declineReason` | standard validation, attribute name "reason" |
| `adopt` → `error` | "This document can no longer be signed.", "Too many attempts. Wait a minute.", or the `cleanPng` message "The signature image is not valid." |
| `finish` → `errors` | "Confirm your access code first.", "This document can no longer be signed.", "Complete the required field: :f." |

## Tests
`tests/Feature/EnvelopeFlowTest.php`:
- `test_full_sequential_flow_completes_and_verifies`
- `test_parallel_invites_everyone_at_once`
- `test_required_fields_and_consent_are_enforced`
- `test_decline_closes_the_envelope`
- `test_void_invalidates_links`
- `test_reminder_replaces_the_link`

`tests/Feature/SenderSignsTest.php`: the sender signing their own envelope from the dashboard.

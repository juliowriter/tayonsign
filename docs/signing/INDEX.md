# Signing

The signer side of TayonSign: the `/s/{token}` page, access codes, ESIGN consent, signature adoption, Finish/decline, routing, and every way files are downloaded.

## Documents

| Document | Description |
|----------|-------------|
| [ABOUT.md](ABOUT.md) | Signer journey end to end: link and token rules, email OTP, consent, field types and stored values, adopting a typed/drawn/uploaded signature, Finish intent, decline, sequential vs parallel routing, page states, the sender signing their own envelope ("Sign now") |
| [SESSION.md](SESSION.md) | `App\Livewire\Sign\Session` reference: properties, every method with guards, rate limits and effects, view data, the `ssSigner` Alpine component in `public/js/simplesign.js`, error messages, tests |
| [CONSENT-DISCLOSURE.md](CONSENT-DISCLOSURE.md) | `resources/disclosures/{locale}.md`, automatic versioning in `disclosures` (`Disclosure::current`), what `consent_given` records, paper copy, decline and withdrawal, editing rules |
| [DOWNLOADS.md](DOWNLOADS.md) | `FileController` (+ admin break-glass): every download route, who may call it, signed-URL lifetimes, file names, response headers, which downloads are audited, the `audit.json` format |

## Quick Reference
- The signing link is `/s/{48-char token}`. Only `sha256(token)` is stored, and only the newest link works: a reminder or "Sign now" replaces it, and void or expiry clears it.
- The access code has 6 digits, lasts 10 minutes, allows 5 attempts per code and 5 codes per hour. It is remembered per browser session (`ss_otp_{recipient id}`).
- The disclosure shown follows the envelope's locale. Editing the `.md` file creates a new version automatically.
- Participant download links last 7 days (`links.download_ttl_days`). A fresh one can be requested on `/verify/{ID}`.
- Turnstile is never shown on signing pages. Their limit is `throttle:sign`, 120/min per IP.

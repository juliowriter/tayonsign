# Security

Threat model, access control, bot/abuse protection, legal (ESIGN/UETA) mapping and HTTP hardening of TayonSign.

## Documents

| Document | Description |
|----------|-------------|
| [ABOUT.md](ABOUT.md) | Security overview: assets and threats table, defense layers, encryption summary, non-negotiable rules, pointers to vault/audit/seal docs |
| [ACCESS-CONTROL.md](ACCESS-CONTROL.md) | Identities (account, `ss_guest`, `ss_sender`, signer token, signed URLs, admin), `OwnedByVisitor` rules, 404-not-403, `GuestClaim`, signer links and OTP, break-glass, blocking |
| [ABUSE-PROTECTION.md](ABUSE-PROTECTION.md) | Turnstile + `HumanCheck` (once per session) + `ProtectsForm` honeypot/min time + JS submit gate; every `AbuseGuard` rule and threshold; held envelopes; all rate limiters with limits; abuse reports, suppressions, sender flags |
| [ESIGN-COMPLIANCE.md](ESIGN-COMPLIANCE.md) | ESIGN/UETA requirement → code mapping (intent, consent, disclosure, attribution, retention), what the service proves and does not prove, disclosure versioning |
| [HTTP-HARDENING.md](HTTP-HARDENING.md) | `SecurityHeaders` values, no CSP, cookies and flags, trusted proxies, nginx rules, what is web-reachable (webroot `public/`, `docs/` is not) |

Related: vault encryption, audit chain and PAdES seal are in [../evidence/INDEX.md](../evidence/INDEX.md).

## Quick Reference
- Non-owners always get **404**; purged files **410**; admin pages 404 for non-admins.
- Turnstile: once per browser session (180 min, `ss_human_until`), never on `/s/{token}`; disabled when keys are missing; fail-open if Cloudflare is down.
- Velocity (distinct recipients hour/day): guest 20/60, account 100/500, Tayon 300/2000; same PDF > 40 recipients/24h; > 3 links; shorteners; raw-IP links; phishing words → `held`.
- Signer link: 48 chars, only sha256 stored, one live link per signer; OTP 6 digits, 10 min, 5 attempts.
- Break-glass: reason (≥ 10 chars) entered on the admin envelope page → one-time session grant → `/admin/envelopes/{id}/file/{file}?grant=`; logged in `admin_actions` + the envelope audit trail.

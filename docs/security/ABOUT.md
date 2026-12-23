# Security overview

How TayonSign protects documents, evidence and recipients: the threat model, the layers of defense and where each layer is documented. Read this first for any security-related task, then follow the pointer to the detailed document.

---

## What we protect, and from whom

| Asset | Threat | Main defense |
|---|---|---|
| Uploaded and signed PDFs, signature images | server or backup theft, curious admins, other users | per-file encryption in the vault ([../evidence/VAULT.md](../evidence/VAULT.md)); ownership checks returning 404; admins see metadata only ([ACCESS-CONTROL.md](ACCESS-CONTROL.md)) |
| Evidence (audit trail, hashes, seal) | rewriting history after the fact | append-only, hash-chained `audit_events` + DB triggers + daily checkpoints ([../evidence/AUDIT-TRAIL.md](../evidence/AUDIT-TRAIL.md)); PAdES seal + RFC 3161 timestamp ([../evidence/SEALING.md](../evidence/SEALING.md)) |
| Signing links | forwarding, guessing, replay | 48-char random token, only its SHA-256 stored, one live link per signer, optional email OTP ([ACCESS-CONTROL.md](ACCESS-CONTROL.md)); the email log is encrypted and keeps no working link once the email is delivered ([../email/ABOUT.md](../email/ABOUT.md)) |
| Recipients' inboxes | phishing / spam sent through the platform | Turnstile, velocity limits, content checks, held-for-review, abuse reports, suppressions ([ABUSE-PROTECTION.md](ABUSE-PROTECTION.md)) |
| Tayon credits and email budget | bots burning validator credits / Rexset quota | Turnstile + honeypot + rate limiters, cached email verdicts ([ABUSE-PROTECTION.md](ABUSE-PROTECTION.md)) |
| Browser sessions | clickjacking, sniffing, downgrade | `SecurityHeaders` middleware, secure cookies ([HTTP-HARDENING.md](HTTP-HARDENING.md)) |
| Legal standing | a signature being challenged | ESIGN/UETA consent, disclosure, intent, attribution evidence ([ESIGN-COMPLIANCE.md](ESIGN-COMPLIANCE.md)) |

## Layers at a glance

1. **Transport:** HTTPS only, HSTS, `X-Frame-Options: DENY`.
2. **Identity:** account (`user_id`) or guest browser (`ss_guest` cookie) or verified guest email (`ss_sender` cookie); signers hold a personal link token. No identity = no access, and the answer is always **404**, never 403.
3. **Bot and abuse gates:** Cloudflare Turnstile once per browser session on protected forms, honeypot + minimum form time, named rate limiters, `AbuseGuard` before every send.
4. **Storage:** every file goes through `App\Services\Vault` (XChaCha20-Poly1305 secretstream, one random key per file wrapped by `SS_VAULT_KEY`). Nothing is ever written outside the vault.
5. **Evidence:** `AuditLog::record()` is the only writer of audit events; the chain is recomputed on every envelope page, the verify page, the certificate and weekly.
6. **Human oversight:** held envelopes and abuse reports go to Admin → Abuse queue; admin file access ("break-glass") needs a written reason and is logged in `admin_actions` **and** in the envelope's audit trail.

## Encryption summary
- **In transit:** see [HTTP-HARDENING.md](HTTP-HARDENING.md).
- **At rest:** vault format, key handling and temp-file rules are in [../evidence/VAULT.md](../evidence/VAULT.md). `SS_VAULT_KEY` is separate from `APP_KEY`; losing it makes every stored document unreadable (it is in the backups, see [../environments/BACKUP-RECOVERY.md](../environments/BACKUP-RECOVERY.md)).
- **Secrets in the DB:** Tayon Integration Keys use Laravel's `encrypted` cast (`tayon_connections.token`) and never reach the browser.
- **One-time codes:** sender and signer codes are stored as `sha256(code . APP_KEY)`, compared with `hash_equals`.

## Non-negotiable rules
- Files only through `Vault`; never log document contents.
- Audit events only through `AuditLog::record()`; never edit or delete `audit_events` (triggers refuse).
- Non-owners get 404 (`abort_unless(... , 404)`), so IDs cannot be probed.
- Turnstile is **never** shown on signing pages (`/s/{token}`).
- Admins see metadata only; content access only through `AdminFileController` (break-glass).
- Never print or commit secrets (`.env`, seal and CA keys, passwords).

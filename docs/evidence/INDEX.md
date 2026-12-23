# Evidence

What TayonSign produces to prove a signing: the completed PDF and Certificate of Completion, the PAdES seal with a trusted timestamp, the hash-chained audit trail, encrypted file storage and the public verification page.

## Documents

| Document | Description |
|----------|-------------|
| [ABOUT.md](ABOUT.md) | The evidence model in one place: each layer (audit chain, checkpoints, document hashes, stamped PDF, seal, certificate, verify page, vault), what it proves, how it is checked, the evidence timeline of one envelope, what is not proven |
| [FINALIZATION.md](FINALIZATION.md) | `FinalizeEnvelopeJob` (queue `pdf`, tries/backoff, uniqueness, watchdog) and `Finalizer`: field stamping rules, per-page footer, PDF metadata, full Certificate of Completion contents, read-back check, troubleshooting stuck envelopes |
| [SEALING.md](SEALING.md) | `Sealer` + `ops/seal/seal.py` (sign/validate options, JSON output, TSA fallback), seal config/env, key directory layout and permissions, `init-ca.sh`, seal certificate reissue, full CA rotation with legacy certificates, `/trust` download, TSAs |
| [AUDIT-TRAIL.md](AUDIT-TRAIL.md) | `AuditLog::record/hashOf/verify/checkpoint`, canonical JSON and hash formula, append-only triggers, `simplesign:verify-chains` / `checkpoint`, the full event catalogue (actor, origin, payload, `AuditText` label) |
| [VAULT.md](VAULT.md) | `Vault` file format (`SSV1`, XChaCha20-Poly1305 secretstream, per-file wrapped keys), `SS_VAULT_KEY`, path layout, every public method, temp files and the daily sweep |
| [VERIFICATION.md](VERIFICATION.md) | `VerifyController` (lookup, show, requestCopy, caCertificate), routes and rate limits, what the public result page shows (masked), the in-browser SHA-256 file check, tombstones |

## Quick Reference
- **Validate a PDF:** `/opt/simplesign/pyhanko/bin/python ops/seal/seal.py validate f.pdf --dir /etc/simplesign` (use `/etc/simplesign/dev` on dev).
- **Check every audit chain:** `php artisan simplesign:verify-chains`. It exits 1 when any chain is broken.
- **Event hash:** `hash = sha256(prev_hash || canonical_json(event))`. The first event's `prev_hash` is 64 zeros.
- **Keep the CA private key offline**, never on the server. The server needs only `seal-key.pem`, `seal-cert.pem`, `ca-cert.pem` and any `*-legacy-N.pem`.
- **TSAs:** DigiCert first, FreeTSA as fallback. If no TSA answers, the envelope is not completed; the job retries and the 10-minute watchdog re-queues it.

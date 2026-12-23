# The evidence model

This page explains what TayonSign records and produces to prove that a document was signed, and how each part can be checked independently. Start here before changing finalization, sealing, the audit trail, the vault or the verify page.

---

## The layers of evidence
| Layer | What it proves | Where | Checked by |
|-------|----------------|-------|------------|
| **Audit trail** | Who did what and when, from creation to completion: views, consent, signature adoption, signing, downloads, admin access | `audit_events` (append-only, one hash chain per envelope), [AUDIT-TRAIL.md](AUDIT-TRAIL.md) | `AuditLog::verify()`: every envelope page, the verify page, the certificate, weekly `simplesign:verify-chains` |
| **Daily checkpoints** | The trail was not rewritten later | `audit_checkpoints` + the daily log + backups | compare with older backups or logs |
| **Document hashes** | Which exact PDF was presented and which one was signed | `documents.upload_sha256` (as uploaded), `documents.sha256` (normalized, the one shown to signers), `envelopes.final_sha256`, `envelopes.certificate_sha256`; also in `document_viewed`, `signed` and `completed` payloads | verify page (in-browser SHA-256) |
| **Completed PDF** | The values and signature images on the exact pages, plus a footer with the verification ID on each page and the Certificate of Completion appended | `Finalizer::buildDocument`, [FINALIZATION.md](FINALIZATION.md) | anyone reading it |
| **PAdES seal + RFC 3161 timestamp** | The file has not changed since sealing, and an independent TSA witnessed the time | pyHanko via `Sealer` / `ops/seal/seal.py`, [SEALING.md](SEALING.md) | any PDF reader's signature panel; `seal.py validate` |
| **Standalone certificate** | The evidence summary and the signed PDF's SHA-256, sealed separately | `Finalizer::buildCertificate` | verify page, PDF reader |
| **Verification ID + public page** | That TayonSign issued the record, with its status and hashes, so a copy can be matched | `/verify/{ID}`, [VERIFICATION.md](VERIFICATION.md) | anyone |
| **Encrypted storage** | Files cannot be read or silently changed at rest | `Vault` (XChaCha20-Poly1305, per-file keys), [VAULT.md](VAULT.md) | authenticated decryption; read-back hash comparison at completion |

## Lifecycle of evidence for one envelope
1. **Upload:**
   - `upload_sha256` is the hash of the file as received.
   - qpdf then normalizes the file, and its `sha256` is taken.
   - The file is encrypted into the vault.
   - `document_added` is recorded with both hashes.
2. **Send:** the verification ID is assigned and `envelope_sent` records the documents, hashes, recipients, routing and expiry.
3. **Signing:**
   - `document_viewed` records the document hashes.
   - `consent_given` records the disclosure version and hash.
   - `signature_adopted` records the PNG hash.
   - `signed` records the intent text, the hash of the values and the document hashes.
   - The recipient row keeps the IP and user agent at signing.
4. **Finalization:**
   1. Stamp the PDF and add the certificate.
   2. Seal it with a timestamp, then hash it.
   3. Build the standalone certificate, which includes the final hash, and seal it too.
   4. Encrypt both into the vault, read them back and compare the hashes.
   5. Mark the envelope `completed`, record `completed` and `sealed`, and email links to everyone.
5. **Afterwards:**
   - Downloads are recorded as `downloaded`.
   - Admin openings are recorded as `admin_access`.
   - Deletion leaves a **tombstone**: the envelope row, the hashes, the audit trail and the verification ID. The verify page keeps working for copies people already have.

## Time
- Server time is UTC, and chrony keeps the servers in sync. Audit times are stored with microseconds.
- The **TSA timestamp** inside the seal is the independent time source. DigiCert is used first, with FreeTSA as the fallback.

## What the evidence does not prove
The certificate says it plainly: TayonSign confirms control of an email address (plus a one-time code when the sender asked for one). It does not prove a person's legal identity, it does not notarize, and it does not give legal advice. Enforceability depends on the document and the law. The mapping to ESIGN/UETA requirements is in `docs/security/`.

## Related code
- Services: `Finalizer`, `Sealer`, `AuditLog`, `Vault`.
- Job: `FinalizeEnvelopeJob`.
- Support: `AuditText`.
- Controllers: `VerifyController`, `FileController`.
- View: `pdf/certificate.blade.php`.
- Scripts: `ops/seal/seal.py`, `ops/seal/init-ca.sh`.

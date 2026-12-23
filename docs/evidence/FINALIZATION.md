# Finalization and the Certificate of Completion

How a fully signed envelope becomes a sealed, completed record: `App\Jobs\FinalizeEnvelopeJob` and `App\Services\Finalizer`, what the stamped PDF and the certificate contain, and how failures are retried.

---

## Trigger
- `EnvelopeService::finishSigning` dispatches `FinalizeEnvelopeJob($envelopeId)` when every signer is `signed`.
- `Lifecycle::finalizeWatchdog` (`simplesign:finalize-watchdog`, every 10 minutes) re-dispatches the job for any `sent` envelope:
  - whose signers have all signed, and
  - whose `updated_at` is more than 15 minutes old.
- That covers a TSA outage that used up all retries, or a lost job.

## The job
| Setting | Value |
|---------|-------|
| Queue | `pdf` (worker runs `--queue=mail,pdf,default`) |
| `tries` | 8 |
| `timeout` | 600 s |
| `backoff` | 30 s, 1 min, 5 min, 15 min, 30 min, 1 h, 2 h |
| Unique | `ShouldBeUnique`, `uniqueId = finalize-{id}` (no parallel runs for one envelope) |
| Locale | switched to `envelopes.locale` while building, restored afterwards |
| `failed()` | after the last try: `Log::error('finalize failed after all retries', {envelope_id, error})`. The envelope stays `sent`; the watchdog re-queues it and Admin → System health shows it ("Envelopes stuck finalizing", "Queue: failed jobs") |

`handle()`:
1. **Load the envelope** with documents, recipients, fields and signatures. Return without doing anything unless `status = sent` and every signer is `signed`.
2. **Build and seal the document:**
   1. `Finalizer::buildDocument($e, $draft)`: the unsealed completed PDF.
   2. `Sealer::seal($draft, $sealed, 'Completed and sealed by TayonSign. Verification ID …')`.
   3. `$finalSha = sha256($sealed)`.
3. **Build and seal the certificate:**
   1. `Finalizer::buildCertificate($e->fresh(...), $finalSha, $certDraft)`: the standalone certificate, which includes the final hash.
   2. `Sealer::seal($certDraft, $certSealed, 'Certificate of Completion sealed by TayonSign…')`.
   3. `$certSha = sha256($certSealed)`.
4. **Store both:**
   1. `Vault::putFile` to `{uuid}/final/{ID}-signed.pdf` and `{uuid}/final/{ID}-certificate.pdf`.
   2. **Read both back** (`Vault::sha256`) and compare. A mismatch throws, so the job retries.
5. **Mark the envelope completed.** It sets:
   - `status = completed`, `completed_at`;
   - `final_path`, `certificate_path`;
   - `final_sha256`, `certificate_sha256`, `final_bytes`;
   - `seal_info`, a subset of the pyHanko summary: `ok, signed, disabled, signer_subject, signer_sha256, timestamp, timestamp_tsa, tsa_url, signing_time, entire_file`.
6. **Record the audit events:**
   - `completed`: `{final_sha256, certificate_sha256}`, actor `system`.
   - `sealed`: `{final_sha256, timestamp, tsa, certificate}`. Only written if the seal was applied.
7. **Notify and push:**
   - `Notifier::completed`: every participant and the owner get download links, then `completion_emailed`.
   - `PushToTayonJob` is dispatched when `tayon_connection_id` is set.
8. **Clean up:** the temp files are always deleted (in `finally`).

**An envelope is never marked completed without its sealed files in the vault.** If sealing fails, `Sealer` throws and the job retries. Sealing fails when no TSA answers or when pyHanko errors. When sealing is disabled (`SS_SEAL_ENABLED=false`), the files are copied unsealed and `seal_info.disabled = true`.

## The completed PDF (`Finalizer::buildDocument`)
- **Library:** FPDI on TCPDF (`setasign\Fpdi\Tcpdf\Fpdi`), points, font `dejavusans` (UTF-8). No header or footer from TCPDF itself.
- **Metadata:**
  - Creator "TayonSign by Tayon (sign.tayon.app)".
  - Author = sender label.
  - Title = envelope title.
  - Subject "Verification ID {ID}".
  - Keywords "TayonSign {ID}".
- **Pages:** every page of every document, in order, at its original size and orientation. Each page is imported as a template, so the original content is unchanged underneath.
- **Field stamping** (`stampField`), with coordinates = the normalized value × the page size:

| Field | Stamped as |
|-------|-----------|
| signature / initials | newest adopted PNG of that kind, fitted in 86% of the box height (bottom-left), plus a 4–5.5 pt caption "TayonSign {ID}" underneath. Skipped when the value is empty |
| checkbox | a square outline; a ZapfDingbats check mark when the value is `1` |
| everything else | the value in `dejavusans`, 5–12 pt, shrunk to fit the width, vertically centred |

- **Footer on every page** (6.5 pt, grey, centred, 14 pt from the bottom): `TayonSign · Verification ID {ID} · {verify URL without scheme} · Page n of t`. It counts pages across all documents.
- **Certificate of Completion** pages are appended at the end (below).

## The Certificate of Completion (`resources/views/pdf/certificate.blade.php`)
TCPDF renders it with `writeHTML`, which supports only tables and inline styles. It is Letter size with 40 pt margins and automatic page breaks. Sections:

| Section | Content |
|---------|---------|
| Header | "TAYONSIGN BY TAYON", title, a one-line description, **QR code** to the verify URL (chillerlan/php-qrcode, ECC M) |
| Summary table | Verification ID and URL, document title, envelope UUID, sender name and email (guest senders: "email verified with a one-time code"), sent time, completed time (the latest `signed_at`), signing order, **Signed PDF SHA-256** (standalone certificate only), audit trail "N events, hash chain intact/BROKEN" + the head hash |
| Documents | name, pages, SHA-256 of the PDF presented for signature (`documents.sha256`) |
| Signers (and copy recipients) | name, email, company; role and order; identity check (unique email link, or email link + one-time access code); sent, opened, access code verified, agreed to electronic records (with the disclosure id), **signed** (UTC); IP and user agent at signing; the signature and initials images; adoption method and the first 20 characters of the signature PNG's SHA-256 |
| Event history | every audit event: time (UTC, milliseconds), `AuditText::label` + `detail`, the actor ("TayonSign" for system events), IP |
| Footer box | "What this certificate shows" / "What it does not show" (email control, not legal identity; no legal advice or notarization), and how to verify (the hash must match) |

- **In the completed PDF:** the certificate is built before the final hash exists, so it has no "Signed PDF SHA-256" row.
- **The standalone certificate** includes the final hash, and its own hash is `certificate_sha256`.
- All times are UTC.

## Temp files
Decrypted sources, signature PNGs and the QR code go to `storage/app/private/tmp/` (`Vault::tempPath`). `Finalizer::cleanup()` deletes them after each build. `simplesign:retention` sweeps anything left there for more than 24 h.

## Troubleshooting
| Symptom | Check |
|---------|-------|
| Envelope stays "sent" after the last signature | `failed_jobs` / `storage/logs/laravel.log` for "Sealing failed: …" (it lists the TSA errors); is the queue worker running (`supervisorctl status simplesign-queue`); can the server reach outbound `timestamp.digicert.com` / `freetsa.org`? The watchdog retries every 10 minutes |
| "Vault read-back mismatch" | disk full or a storage problem; the job retries |
| Admin → System health "Last seal" red | the last completed envelope has no `seal_info.signed` (sealing disabled or a misconfiguration) |

## Tests
- `EnvelopeFlowTest::test_full_sequential_flow_completes_and_verifies` runs the whole flow with sealing disabled.
- `SealingTest` runs the real pyHanko and TSA with the dev keys.

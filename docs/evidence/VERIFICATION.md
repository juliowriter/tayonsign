# Public verification (`/verify`)

`App\Http\Controllers\VerifyController` and the verify views: looking up a verification ID, what the result page shows (masked), the in-browser file hash check, "email me a fresh link", the CA download, rate limits and tombstones.

---

## Routes
| Route | Name | Handler | Limits |
|-------|------|---------|--------|
| `GET /verify`, `/pt-br/verificar`, `/es/verificar` | `seo.verify.{locale}` | `MarketingController@page` → `marketing/verify.blade.php` (lookup form + explainer copy from `lang/*/marketing.php` `pages.verify`, FAQ) | — (indexable SEO page) |
| `POST /verify` | `verify.lookup` | `lookup` | `throttle:verify` |
| `GET /verify/{verificationId}` (`[0-9A-Za-z]{10}`) | `verify.show` | `show` → `verify/show.blade.php` | `throttle:verify` |
| `POST /verify/{verificationId}/copy` | `verify.copy` | `requestCopy` | `throttle:verify` + 5/h per IP |
| `GET /trust/simplesign-ca.pem` | `trust.ca` | `caCertificate` | — |

`throttle:verify` = 30/min and 1000/day per IP. The verification ID is random (10 Crockford base32 characters, about 50 bits), so IDs cannot be enumerated. Result pages are `noindex` (`SeoHeaders`: every page that is not a public SEO page).

## Methods
- **`lookup(Request)`:**
  - Strips non-alphanumerics and uppercases the input.
  - If it is not 10 characters, redirects back to the verify page with `verify_error` ("A verification ID has 10 letters and numbers, for example 7K3M9QX2HT.").
  - Otherwise redirects to `verify.show`.
- **`show(id, AuditLog, Notifier)`:**
  - Uppercases the ID and maps the common misreadings `O→0`, `I→1`, `L→1`.
  - Finds the envelope by `verification_id`, any status except `draft`.
  - **Not found:** 404 with the "No document with this verification ID" view ("…A document that shows an ID we cannot find was not issued by TayonSign.").
  - **Found:** passes `chain` (`AuditLog::verify`), a `mask` closure (`Notifier::maskEmail`) and `hashes` (final, certificate, and each original's `sha256` + `upload_sha256`).
- **`requestCopy(Request, id, Notifier)`:**
  - Normalizes the ID like `show()` (uppercase, O→0, I/L→1).
  - Counts as one try for that IP (key `verify-copy:{ip}`, 5 per hour) when the email is valid.
  - **Signer or CC (case-insensitive email match)** of a completed, non-purged envelope → `Notifier::copyLink`, which sends fresh 7-day links to the final PDF and certificate and records `copy_link_sent`.
  - **Email is the owner's** → `Notifier::manageLink` (guest magic link).
  - **The answer is always the same** ("If this email belongs to a participant of this document, a new download link is on its way."), so it cannot be used to find out which emails took part.
- **`caCertificate(Sealer)`:** all `ca-cert*.pem`, the current one first, as `tayonsign-ca.pem`. See [SEALING.md](SEALING.md#trust-download-trustsimplesign-capem-route-trustca).

## What the result page shows (`verify/show.blade.php`)
| Block | Content |
|-------|---------|
| Status banner | completed: "Issued by TayonSign and completed" (number of signers, title, completion time UTC); any other status: "Issued by TayonSign, not completed" with the status ("A document from this request is not a completed, signed record.") |
| **Check your copy** (completed only) | drop zone; `ssVerify` hashes the file **in the browser** with WebCrypto SHA-256 (never uploaded) and compares it with `final_sha256` → "Exact match: this is the signed document"; `certificate_sha256` → "authentic Certificate of Completion"; any original `sha256`/`upload_sha256` → "This is the original document as it was sent for signature… not the signed record"; otherwise "No match" with the computed hash and a note that any change, even re-saving or printing to PDF, changes the file; browsers without WebCrypto → compare by hand |
| Signature record | verification ID, title + page count, sender name + **masked** owner email, sent and completed times (UTC); each signer: name, masked email, signed time or status, `email link` or `email + access code` |
| Tombstone note | when `purged_at` is set: "The owner deleted the files on :d. This record (hashes and audit trail) is kept so copies can still be verified." |
| Integrity checks | audit chain intact ("N events, hash chain verified now") or failed; sealed with the TayonSign document certificate (PAdES), or "No cryptographic seal (hash record only)"; trusted timestamp + TSA name (from `seal_info`); certificate on record; the final and certificate SHA-256 |
| Trust hint | readers show the seal as "unknown" until you trust the CA → link to `/trust/simplesign-ca.pem` and the security page |
| Need your copy again? | (completed, not purged) email form → `verify.copy` |
| Disclaimer | `marketing.common.disclaimer` |

Masking (`Notifier::maskEmail`): the first 2 characters of the local part, then 1–6 `•`, then `@domain` (e.g. `ma••••@example.com`). Full emails, IPs and events never appear on the public page.

## Tombstones
- **What a purge deletes:** after a retention purge or an owner deletion, the vault folder is deleted and the paths are set to NULL.
- **What stays:**
  - the envelope row, the document rows with their hashes, `final_sha256`/`certificate_sha256` and `seal_info`;
  - the whole audit trail (ending in `purged`).
- **So the verify page still works:** it confirms the record and matches copies by hash. It just no longer offers download links.

## Tests
- `EnvelopeFlowTest::test_full_sequential_flow_completes_and_verifies`: the verify page after completion.
- `LegacyHostTest`: the verify page on the old hosts, with canonical links to `sign.tayon.app`.

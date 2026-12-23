# Downloads and file access

Every document, signed PDF, certificate and export leaves the vault through `App\Http\Controllers\FileController` (or `AdminFileController` for break-glass). This page lists who may download what, the link lifetimes, the response headers, and which downloads are audited.

---

## Routes and methods
| Route (name) | Method | Who | Checks | Audited |
|--------------|--------|-----|--------|---------|
| `GET /e/{envelope}/doc/{document}` (`envelopes.document`) | `ownerDocument` | owner (account, `ss_guest` cookie or verified guest email) | `isOwnedByVisitor()` else 404; document of this envelope with a path (404 unknown, 410 purged) | no (inline view for the editor/show page) |
| `GET /e/{envelope}/download/{file}` file ∈ `final, certificate, audit` (`envelopes.download`) | `ownerDownload` | owner | owner else 404; `audit` → JSON (any status, **also after a purge**); `final`/`certificate`: purged → 410, need `completed` | `downloaded` `{file}` (final/certificate) |
| `GET /s/{token}/doc/{document}` (`sign.document`) | `signerDocument` | signer with a live token | token → signer; envelope `sent` or `completed` | no (inline, used by pdf.js) |
| `GET /s/{token}/download/{file}` file ∈ `original, final, certificate` (`sign.download`) | `signerDownload` | signer with a live token | `original`: envelope `sent`/`completed`, `?d={document uuid}`; `final`/`certificate`: completed **and** `completed_at` within `links.download_ttl_days` (7) | `downloaded` `{file}` or `{file: "original: <name>"}` (actor = the recipient) |
| `GET /d/{recipient}/{file}` file ∈ `final, certificate` (`files.participant`) | `participantDownload` | anyone holding the signed URL (sent to participants) | `signed` middleware (URL signature + expiry); envelope completed; purged → 410 | `downloaded` (actor = that recipient) |
| `GET /account/export/{export}` (`account.export.download`) | `export` | logged-in user who owns the export | `status = ready`, not expired (410) | no |
| `GET /admin/envelopes/{envelope}/file/{file}?grant=…` (`admin.envelopes.file`) | `AdminFileController::show` | admin | one-time session grant from `EnvelopeShow::openFile` with a reason ≥ 10 characters (422 otherwise; see `docs/admin/BREAK-GLASS.md`), not purged (410), `final`/`certificate` need completed, otherwise a document uuid | `admin_access` in the envelope trail **and** `admin_actions` (`envelope.file_access`) |

Throttles:
- `throttle:files`: 240/min per user or guest. Applies to `envelopes.document`, `envelopes.download` and `files.participant`.
- `throttle:sign`: 120/min per IP. Applies to the `/s/` routes.

## Link lifetimes
| Link | Lifetime | Issued by |
|------|----------|-----------|
| Participant download `/d/{recipient uuid}/{file}` | `links.download_ttl_days` = 7 days (`URL::temporarySignedRoute`) | `Notifier::participantLink`, used in the completion email, the "copy" email from the verify page (`copyLink`), and retention notices |
| Signer token downloads of completed files | 7 days after `completed_at` | the signing link itself |
| Guest "manage" magic link | `links.manage_ttl_days` = 7 | `Notifier::manageLink` (see `docs/accounts/`) |
| Export ZIP | `retention.export_ttl_days` = 7 | `ExportJob` |

- Signed URLs include the host in their signature, so they work only on the host they were issued for. `LegacyHostRedirect` never redirects URLs with `?signature=`.
- After a link expires, anyone who took part can get a new one from `/verify/{ID}` ("Need your copy again?"). See [../evidence/VERIFICATION.md](../evidence/VERIFICATION.md).

## File names
| File | Download name |
|------|---------------|
| Signed PDF | `{slug(title, 60)}-signed-{VERIFICATIONID}.pdf` |
| Certificate | `{slug(title, 60)}-certificate-{VERIFICATIONID}.pdf` |
| Original | the stored document name |
| Audit JSON | `audit-{VERIFICATIONID or envelope uuid}.json` |
| Export | `simplesign-export-YYYY-MM-DD.zip` |
| Admin break-glass | `{VERIFICATIONID}-final.pdf`, `{VERIFICATIONID}-certificate.pdf` or the document name |

## Response headers (`Vault::response`)
`Content-Type` (`application/pdf` by default), and `Content-Disposition` set to `inline` or `attachment` with both `filename=` and an RFC 5987 `filename*=`. They also send:
- `Cache-Control: private, no-store, max-age=0`
- `X-Content-Type-Options: nosniff`
- `X-Robots-Tag: noindex, nofollow`

The body is decrypted chunk by chunk as it streams (`StreamedResponse`); the whole file is never held in memory.

## audit.json format (`FileController::auditJson`, also `auditJsonFor` for exports)
```json
{
  "envelope": { "uuid": "…", "title": "…", "status": "completed", "verification_id": "7K3M9QX2HT",
                "verify_url": "https://sign.tayon.app/verify/7K3M9QX2HT", "final_sha256": "…", "certificate_sha256": "…",
                "sent_at": "ISO-8601", "completed_at": "ISO-8601" },
  "chain": { "ok": true, "events": 23, "broken_at": null, "head": "<last hash>" },
  "hash_algorithm": "sha256(prev_hash || canonical_json(event)) — see docs/evidence/AUDIT-TRAIL.md",
  "events": [ { "seq": 1, "event": "envelope_created", "description": "Envelope created",
                "occurred_at": "2026-11-20 14:03:11.123456 UTC", "actor_type": "sender", "actor": "Sam <sam@example.com>",
                "ip": "…", "user_agent": "…", "payload": { … }, "prev_hash": "000…0", "hash": "…" } ]
}
```
- `Cache-Control: private, no-store`. The JSON is pretty-printed, with unescaped slashes and unicode.
- `ExportJob` puts the same JSON into each envelope's folder in the ZIP.
- Each event has `prev_hash` and `hash`, so anyone can recompute the chain (see [../evidence/AUDIT-TRAIL.md](../evidence/AUDIT-TRAIL.md)).

## Rules
- Never serve a vault file any other way. Add a method here, with an ownership or token check and an audit record where it makes sense.
- Non-owners get **404**, never 403. Files of a purged envelope get **410** (the owner's audit JSON stays available).

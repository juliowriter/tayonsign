# Envelopes

The sender side of TayonSign: the envelope state machine, PDF upload, the editor, sending and routing, the list and detail pages, templates and scheduled lifecycle work (reminders, expiry, retention, export).

## Documents

| Document | Description |
|----------|-------------|
| [ABOUT.md](ABOUT.md) | What an envelope is; statuses draft, held, sent, completed, declined, voided, expired; every transition with its `EnvelopeService`/`FinalizeEnvelopeJob`/`Lifecycle` method and side effects; recipient statuses; signing-link token rules; code map |
| [UPLOAD.md](UPLOAD.md) | `POST /envelopes` and `POST /e/{uuid}/documents` (UploadController), `addDocument`/`removeDocument`, PdfTools qpdf/pdfinfo checks and rewrite, every PdfRejected message, limits (25 MB, 200 pages, 5 docs), the `ssUploader` browser queue |
| [EDITOR.md](EDITOR.md) | `Envelopes\Editor` 4 steps: public properties, every action (recipients, Tayon contacts, fields autosave `saveFields`, send settings validation, save draft, discard), field types and default sizes, routing numbering, guest sender code verification |
| [SENDING.md](SENDING.md) | Pre-send gates and `sendProblems`, `EnvelopeService::send` step by step, AbuseGuard hold and admin release, `startRouting`/`inviteNext` for parallel and sequential groups, every email triggered, manual `remind` |
| [MANAGEMENT.md](MANAGEMENT.md) | `/documents` list (tabs, search, guest manage link) and `/e/{uuid}` page (remind, void, delete with grace or cancel, sign now, Tayon retry, save as template), owner downloads, audit JSON format |
| [TEMPLATES.md](TEMPLATES.md) | `Templates` service (`fromEnvelope`, `use`, `delete`), the template JSON roles/documents/fields and their vault copies, the `/templates` page (use, rename, delete) |
| [LIFECYCLE.md](LIFECYCLE.md) | Scheduled commands, config values, automatic reminders, expiry, finalize watchdog, retention notices, purges and tombstones, owner deletion, `ExportJob` ZIP contents and download |

## Quick Reference
- The state machine is `app/Services/EnvelopeService.php`. Housekeeping is `app/Services/Lifecycle.php`. Limits live in `config/simplesign.php`.
- Defaults: parallel routing, 30-day expiry (maximum 120), reminders after 2 days then every 3 (maximum 3), at most 25 recipients and 500 fields.
- Every reminder, and every "Sign now" press, issues a new signing link and kills the old one. Void and expire kill all links.
- Nothing is deleted silently: there is a 7-day notice or grace period first, and a purge keeps the row, the hashes and the audit trail.
- Non-owners always get 404 (`isOwnedByVisitor()`). A non-draft envelope opened in the editor answers 409 or redirects to `/e/{uuid}`.

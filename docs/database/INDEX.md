# Database

MariaDB schema (every table, column, index, status value and the append-only audit triggers) and the Eloquent models built on it.

## Documents

| Document | Description |
|----------|-------------|
| [SCHEMA.md](SCHEMA.md) | All tables by area: envelopes, documents, recipients, fields, signatures, templates; audit_events and audit_checkpoints with their triggers; disclosures, sender_verifications, recipient_otps, email_checks, email_log, suppressions, abuse_reports, sender_flags, retention_notices, exports, tayon_connections, admin_actions, promo_slots and users. Columns with type, null, default and meaning, the JSON shapes, the migration list and the status-value table |
| [MODELS.md](MODELS.md) | Every `app/Models` class: relations, casts, constants (`Envelope` statuses and `CLOSED`, `Field::TYPES` and `AUTO`, `Recipient::COLORS`), helpers (`issueToken`/`findByToken`, `currentRoutingOrder`, `Disclosure::current`, `Suppression::blocks`, `SenderFlag`, `PromoSlot::forKey`), the append-only guards and the `OwnedByVisitor` ownership trait |

## Quick Reference
- Engine: MariaDB or MySQL in production; the tests use in-memory sqlite.
- The main migration `2026_11_20_000200_create_simplesign_tables.php` cannot be rolled back (`down()` throws): restore from backup instead.
- `audit_events` and `audit_checkpoints` refuse UPDATE and DELETE (triggers plus model hooks). Write events only through `AuditLog::record()`.
- An envelope row is never deleted. A purge nulls the file paths and sets `purged_at` (a tombstone).
- Field coordinates `x/y/w/h` are fractions (0–1) of the page, measured from the top left. `page_sizes` are in points.

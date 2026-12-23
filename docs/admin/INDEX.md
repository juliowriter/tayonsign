# Admin

The `/admin` area: access control, admin creation, every admin page and action, break-glass content access, and the Tayon promo boxes.

## Documents

| Document | Description |
|----------|-------------|
| [ABOUT.md](ABOUT.md) | Access (`auth` + `AdminOnly` → 404), `simplesign:make-admin`, admin menu/routes table, metadata-only principle, `admin_actions` logging and every action value, admin tests |
| [PAGES.md](PAGES.md) | Each Livewire admin page (Dashboard, Envelopes, EnvelopeShow, Abuse, Users, UserShow, Emails, Health, Promos): data shown, URL filters, every action method and its effect, health check thresholds |
| [BREAK-GLASS.md](BREAK-GLASS.md) | Opening document content as an admin: reason ≥10 chars carried by a one-time session grant (never in the URL), `AdminFileController::show` rules (422/410/404), double logging in `admin_actions` and the envelope audit trail |
| [PROMOS.md](PROMOS.md) | Promo slots `sidebar`/`home`: `Promo::SLOTS` breakpoints, `promo_slots` schema, `PromoSlot` caching, display partial, image storage and `/promo/{file}` route, admin editor methods |

## Quick Reference

- Make an admin: `php artisan simplesign:make-admin email@example.com` (then `chown -R nginx:nginx storage bootstrap/cache` if run as root).
- Non-admins get 404 on every `/admin/*` URL; admins cannot block, demote or delete themselves.
- Held envelopes: Admin → Abuse queue → envelope → Release / Void / Block sender / Trust sender.
- Failed emails: Admin → Email log → Retry. Health turns red on stale backups (>30 h), failed jobs, expiring seal cert (<60 days).
- Every admin state change is written to `admin_actions`; file access also to the envelope audit trail (`admin_access`).

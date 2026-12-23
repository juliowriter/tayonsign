# Admin area

Overview of `/admin`: who can reach it, how admins are created, the menu, the logging rule (`admin_actions`) and the "metadata only" principle. Start here for any admin task.

---

## Access

| Layer | Rule |
|---|---|
| Routes | `routes/web.php`: group `middleware(['auth', 'admin'])->prefix('admin')->name('admin.')` |
| `admin` alias | `App\Http\Middleware\AdminOnly` (registered in `bootstrap/app.php`): `abort_unless($request->user()?->is_admin, 404)` — non-admins get **404**, never 403, so the area is not discoverable |
| Not signed in | `auth` redirects to `/login` |
| Blocked admin | `EnsureNotBlocked` (web group) signs any blocked account out on its next request |
| Column | `users.is_admin` (bool) |

All admin pages are Livewire components in `app/Livewire/Admin/` with `#[Layout('layouts.app')]`; views in `resources/views/livewire/admin/`.

## Creating an admin

```bash
php artisan simplesign:make-admin someone@example.com [--name="Name"] [--password=secret]
chown -R nginx:nginx storage bootstrap/cache   # when run as root
```

`routes/console.php`: lower-cases the email; if no user exists it creates one (name = `--name` or the part before `@`, password = `--password` or a random 16-character one that is printed once), then sets `is_admin = true` and `status = active`. Existing admins can also promote/demote other users from Admin → Users → user page (**Make admin / Remove admin**); nobody can change, block or delete their own account there.

## Menu (`resources/views/layouts/partials/navbar.blade.php`)

Shown in an extra sidebar section only when `auth()->user()?->is_admin`. The top bar also shows a red **Administrator** badge (`topbar.blade.php`, hidden below `md`).

| Label | Route | Path | Component |
|---|---|---|---|
| Dashboard | `admin.dashboard` | `/admin` | `Admin\Dashboard` |
| Envelopes | `admin.envelopes` | `/admin/envelopes` | `Admin\Envelopes` |
| — envelope detail | `admin.envelopes.show` | `/admin/envelopes/{envelope uuid}` | `Admin\EnvelopeShow` |
| — break-glass file | `admin.envelopes.file` | `/admin/envelopes/{envelope}/file/{file}` | `AdminFileController::show` |
| Abuse queue | `admin.abuse` | `/admin/abuse` | `Admin\Abuse` |
| Users | `admin.users` | `/admin/users` | `Admin\Users` |
| — user detail | `admin.users.show` | `/admin/users/{user id}` | `Admin\UserShow` |
| Email log | `admin.emails` | `/admin/emails` | `Admin\Emails` |
| System health | `admin.health` | `/admin/health` | `Admin\Health` |
| Promo boxes | `admin.promos` | `/admin/promos` | `Admin\Promos` |

Details of each page: [PAGES.md](PAGES.md).

## Principles

- **Metadata only.** Admin pages show titles, emails, statuses, timestamps, hashes, audit events and email subjects — never document content or signature images. Opening a file requires a written reason ([BREAK-GLASS.md](BREAK-GLASS.md)).
- **Every state-changing action is logged** with `AdminAction::log($action, $targetType, $targetId, $meta)` → table `admin_actions` (`admin_id` = `auth()->id()`, `action`, `target_type`, `target_id`, `meta` JSON, timestamps; FK `admin_id` → users, null on delete). The user page shows the last 20 actions targeting that user.
- Envelope actions also go through `EnvelopeService` (`release`, `void`), so the envelope's own audit trail records them with actor `admin`.

## `admin_actions.action` values

| Action | Target | From |
|---|---|---|
| `block`, `unblock` | user | `Users::toggleBlock`, `UserShow::toggleBlock` |
| `promote`, `demote` | user | `UserShow::toggleAdmin` |
| `delete` | user | `UserShow::deleteUser` (meta: email, name) |
| `envelope.release` | envelope | `EnvelopeShow::release` |
| `envelope.void` | envelope | `EnvelopeShow::void` (meta: reason) |
| `sender.blocked`, `sender.trusted`, `sender.none` | envelope | `EnvelopeShow::flagSender` (meta: email) |
| `envelope.file_access` | envelope | `AdminFileController::show` (meta: file, reason) |
| `email.retry` | email_log | `Emails::retry` (meta: type) |
| `abuse.resolve` | abuse_report | `Abuse::resolve` (meta: resolution) |
| `promo.update`, `promo.remove_image` | promo_slot | `Promos::save`, `Promos::removeImage` |

## Tests

`tests/Feature/AdminTest.php`: every admin page returns 404 to a normal user and 200 to an admin; the dashboard shows "Median time to complete"; break-glass: no grant or `?reason=` in the URL → 422, a reason under 10 chars → validation error, the one-time grant → 200 once (then 422) plus `admin_actions` row and `admin_access` audit event; clearing a blocked sender flag reactivates the account; `Emails::retry` is logged. `tests/Feature/PromoTest.php` covers the promo page ([PROMOS.md](PROMOS.md)).

# Tayon CRM integration: overview

What the Tayon CRM integration does for TayonSign users, who can use it, how it is switched on, off or into demo mode, and how a user connects their Tayon account. Start here for any task touching CRM contacts, PDF imports or the push-back after completion.

---

## What it does

Tayon customers with a TayonSign **account** (guests cannot) connect their Tayon **Integration Key** once and then can:

1. **Pick CRM contacts as signers** in the editor ("From Tayon CRM"): search by name, email or company; the contact's `uid` is stored on the recipient (`recipients.tayon_contact_uid`).
2. **Import a PDF** attached to a contact ("Import a PDF from Tayon CRM" on the documents step); it goes through the same checks/normalization as an upload (`EnvelopeService::addDocument`, `documents.source = 'tayon'`).
3. **Save the result back** (opt-in checkbox on the review step): after completion, `PushToTayonJob` attaches the signed PDF and the Certificate of Completion to every recipient's contact as private files, adds a note with the verification link, the tag `TayonSign: signed`, and a `document_signed` automation event. Recipients not picked from the CRM are found or created by email.

The API is Tayon's `app.tayon.ai/api/v1/sign/*`; the calls TayonSign makes are listed in [CLIENT.md](CLIENT.md). The integration is optional: a self-hosted copy works without it.

## Switches

| Env var | Default | Effect |
|---|---|---|
| `TAYON_SIGN_ENABLED` | `true` | `false` hides every CRM button (editor, review checkbox, the `TayonPanel` component) and stops new envelopes from being linked. Emergency switch |
| `TAYON_SIGN_FAKE` | `false` | `true` binds `FakeTayonSign` (120 demo contacts, a generated demo PDF, writes are no-ops) and the panel shows a "Demo mode" banner. Tests always use it (`phpunit.xml`) |
| `TAYON_SIGN_API_URL` | `https://app.tayon.ai` | API base; `/api/v1/sign` is appended |

The binding is in `AppServiceProvider::register()` (`TayonSign` → `FakeTayonSign` or `new TayonSignClient(config('services.tayon.sign_url'))`). After changing these on prod: `php artisan config:cache` and restart php-fpm + worker. Admin → System health shows "Tayon CRM API" (demo mode or the URL).

This integration is separate from **email validation**, which uses another Tayon service and its own key (`TAYON_VALIDATE_EMAIL_TOKEN`, see `docs/email/`).

## Connection flow

Two ways in: the **Tayon launch** (Tayon → Apps → Doc Sign creates an automatic connection, `source = tayon_launch`, see [LAUNCH.md](LAUNCH.md)) or a **pasted key** (`source = manual`):

1. Signed-in user opens the CRM panel from the editor (`Livewire.dispatch('tayon-open', {mode, envelope})`). Guests see "create a free account / sign in" instead.
2. They paste an Integration Key (Tayon → Settings → API keys). `TayonPanel::connect()` checks length (10–200), calls `TayonSign::me()`; on success it deletes the user's previous pasted (`manual`) connection, keeps the automatic one, and stores a new `tayon_connections` row (`token` with Laravel's `encrypted` cast, `account_name` from `/me`, `label` "Tayon").
3. The key is never sent to the browser (`$hidden = ['token']`; the UI shows `maskedToken()` = `••••` + last 4 chars).
4. The user's "current" connection is `User::tayonConnection()`: the latest `last_used_at` (updated on each launch, search and successful push), newest on a tie.
5. Disconnect: the panel's "Disconnect" or Account → connections "Remove" (`Account\Profile::removeConnection`) deletes the row. Envelopes keep their `tayon_connection_id`; a push for a deleted connection saves nothing and marks the envelope's Tayon status as failed ("The Tayon connection was removed…").

## Data touched

| Where | Column / table |
|---|---|
| `tayon_connections` | `user_id`, `source` (`manual` / `tayon_launch`), `tayon_account_uid`, `label`, `token` (encrypted), `account_name`, `last_used_at` |
| `users` | `tayon_account_uid`, `created_via` (set by the launch) |
| `envelopes` | `tayon_connection_id` (set on send when the checkbox is on), `tayon_push_status` (`pending` / `done` / `failed`), `tayon_push_info` (JSON: `contacts` + `at`, or `error` + `kind` + `at`) |
| `recipients` | `tayon_contact_uid` |
| `documents` | `source = 'tayon'` |
| `audit_events` | `tayon_pushed` (`{contacts: n}`, actor system; shown as "Saved to Tayon CRM") |

## Related

- [CLIENT.md](CLIENT.md): interface, HTTP client, errors, fake
- [FEATURES.md](FEATURES.md): panel actions, editor hooks, push job step by step
- [LAUNCH.md](LAUNCH.md): opening TayonSign from Tayon's Apps menu
- Tests: `tests/Feature/TemplatesAndTayonTest.php::test_tayon_panel_connects_picks_contacts_and_imports_a_pdf`

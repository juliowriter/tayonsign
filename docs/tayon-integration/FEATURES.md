# Tayon features: panel, editor hooks and the push-back job

How the CRM features work end to end: the `TayonPanel` Livewire modal (connect, search, pick, import, disconnect), how the editor receives picked contacts and links an envelope to a connection, and what `PushToTayonJob` writes back after completion (steps, idempotency keys, retries, failure handling). Read when changing any of these screens or the post-completion push.

---

## `App\Livewire\TayonPanel` (view `livewire/tayon-panel.blade.php`)

Rendered once at the bottom of the editor when `services.tayon.sign_enabled` is true. Opened by the browser event `tayon-open` with `{mode: 'contacts'|'files', envelope: <uuid>}`.

| Property | Meaning |
|---|---|
| `open` | modal visible (Esc closes) |
| `mode` | `contacts` (add signers) or `files` (import a PDF) |
| `envelopeUuid` | `#[Locked]` target envelope |
| `token` | key being pasted (cleared after connect) |
| `search`, `contacts`, `cursor` | search box (`wire:model.live.debounce.400ms`), results, next-page cursor |
| `fileContact`, `files` | contact whose PDFs are listed, and those files |
| `error` | message shown in the red alert |

| Action | Behaviour |
|---|---|
| `openPanel($mode, $envelope)` (`#[On('tayon-open')]`) | resets state, opens, runs a search if connected |
| `connect(TayonSign)` | requires login; key length 10–200; `me()`; replaces the user's pasted (`manual`) connection with the new one, keeping the automatic `tayon_launch` one; toast "Tayon connected: ‹account›"; first search |
| `updatedSearch()` / `runSearch($more = false)` | `searchContacts(…, 20)`; "Load more" appends with the cursor; touches `last_used_at` |
| `pick($i)` | **contacts mode:** refuses contacts without email, dispatches `tayon-contact-picked` with the contact + toast ":name added". **files mode:** loads `contactFiles()`; "This contact has no PDF files." when empty |
| `importFile($fileUid, …)` | envelope must be owned by the visitor (`isOwnedByVisitor`) and a draft, else 404; downloads to a vault temp path with the `SS_MAX_MB` limit; `EnvelopeService::addDocument($e, $tmp, $name, 'tayon')`; closes, toasts "Imported from Tayon.", dispatches `documents-changed`; `TayonException`/`PdfRejected` messages shown; temp file always deleted |
| `disconnect()` | deletes the user's connections (confirmation dialog) |

Guests see an explanation and "Create free account" / "Sign in" buttons. In fake mode a yellow "Demo mode" banner is shown.

## Editor hooks (`App\Livewire\Envelopes\Editor`)

- Buttons (only when signed in for the import, and `sign_enabled`): "Import a PDF from Tayon CRM" on the documents step, "From Tayon CRM" on the recipients step.
- `addTayonContact(array $contact)` (`#[On('tayon-contact-picked')]`): skips duplicates by email (toast ":name is already a recipient."), fills the first empty recipient row or adds one; sets name (≤120), lowercased email, company (≤120), `tayon` = contact uid; turns `useTayon` on. Recipient rows with a uid show a "Tayon CRM" badge; the uid is saved as `recipients.tayon_contact_uid`.
- Review step: checkbox `useTayon` "When completed, save the signed PDF and certificate to the signers' contacts in Tayon CRM", shown when the user has a connection and `sign_enabled`. It defaults to on when the envelope already has a connection or a CRM contact was picked.
- On save/send the envelope gets `tayon_connection_id` = `User::tayonConnection()` (the latest-used connection) when `useTayon` is on (else null).

## `App\Jobs\PushToTayonJob`

Dispatched by `FinalizeEnvelopeJob` after a successful completion when `tayon_connection_id` is set, and by the envelope page's "Retry" (`Envelopes\Show::retryTayon`, which resets `tayon_push_status` first). Queue `default`, `$tries = 6`, backoff 60 s, 5 min, 15 min, 1 h, 2 h.

Returns early when the envelope is missing, not completed, or `tayon_push_status === 'done'`. When the connection was **removed** after sending, it sets `tayon_push_status = failed` with `tayon_push_info = {error: "The Tayon connection was removed, so nothing was saved to the CRM.", kind: disconnected, at}` and stops (the envelope page shows that message without a Retry button).

Steps:
1. `tayon_push_status = pending`; decrypt the sealed final PDF and certificate from the vault to temp files.
2. For every **signer**, and for **copy recipients only when they were picked from the CRM** (`tayon_contact_uid` set; a cc typed by hand never becomes a new contact):
   - `uid` = `tayon_contact_uid`, or `upsertContact(email, name, company)` (find-or-create by email); skip if none.
   - idempotency prefix `ss-<verification_id>-<recipient uuid>`:

| Call | Content | Idempotency key |
|---|---|---|
| `uploadContactFile` | `<ID> - <title> (signed).pdf` | `<prefix>-final` |
| `uploadContactFile` | `<ID> - Certificate of Completion.pdf` | `<prefix>-cert` |
| `addNote` | `Signed through TayonSign: "<title>" on <date> UTC.` + `Verification: <verify url>` | `<prefix>-note` |
| `addTags` | `['TayonSign: signed']` | — (server-side no-op on repeat) |
| `event` | `document_signed` with `title, verification_id, verify_url, completed_at, role, sha256` (final PDF) | `<prefix>-event` |

3. Success: `tayon_push_status = done`, `tayon_push_info = {contacts: [uids], at}`, audit event `tayon_pushed` (`{contacts: n}`), connection `last_used_at` touched.
4. `TayonException`: `tayon_push_status = failed`, `tayon_push_info = {error, kind, at}`. Kinds `auth` and `forbidden` stop (a retry cannot help; the owner sees the error and a Retry button); every other kind is rethrown so the queue retries. Because every write carries an idempotency key, a retry after a partial run duplicates nothing.
5. Temp files are always deleted.

The envelope page (`livewire/envelopes/show.blade.php`) shows "saved to :n contact(s)" when done, or the error with a **Retry** button when failed (no Retry for `kind = disconnected`).

## Testing

`tests/Feature/TemplatesAndTayonTest.php::test_tayon_panel_connects_picks_contacts_and_imports_a_pdf` (fake client): invalid key error, connect stores the key encrypted, search "Olivia" + pick dispatches `tayon-contact-picked`, files mode imports a second document with `source = 'tayon'`, the editor fills recipient 0 with the CRM uid.

Manual end to end against a real Tayon account: set `TAYON_SIGN_FAKE=false` in `.env`, `php artisan config:clear`, connect a key, add a CRM signer, import a contact PDF, complete, and check the contact's two files, note, tag and event. Delete test contacts afterwards.

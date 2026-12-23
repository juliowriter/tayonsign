# Break-glass file access

How an admin opens the content of an envelope (uploaded PDF, signed PDF or certificate): the reason requirement, the double logging and the controller rules. Read it before changing admin access to documents.

---

## Why

Admins see metadata only. Content is opened only for an abuse investigation or at the owner's request, and every opening is visible to the owner in the envelope's own audit trail.

## Flow

1. Admin → Envelopes → envelope detail, card **Open content (break-glass)**.
2. Type a reason (`reason`, 10–300 characters; validated in `EnvelopeShow::openFile`).
3. Click a document name, **Signed PDF** or **Certificate**. `openFile($file)` stores a **one-time grant** in the session,
   `ss_break_glass.{32 random chars}` = `{envelope id, file, reason, admin id, expires = now + 120 s}`, and redirects to
   `route('admin.envelopes.file', [$envelope, $file]).'?grant=…'`. The reason never appears in a URL (URLs land in web-server logs).
4. `App\Http\Controllers\AdminFileController::show` streams the decrypted file.

## Route

`GET /admin/envelopes/{envelope}/file/{file}` → name `admin.envelopes.file`, middleware `auth` + `admin` (non-admin → 404). `{envelope}` binds by uuid.

## Controller rules (`AdminFileController::show`)

| Condition | Response |
|---|---|
| No valid grant: `session()->pull('ss_break_glass.'.grant)` missing, or its envelope, file or admin differ, or it expired (120 s) | **422** "Open the file from the envelope page with a reason of at least 10 characters." (a `?reason=` in the URL is ignored) |
| Grant reason shorter than 10 chars (after trim) | **422** "A reason of at least 10 characters is required." |
| Envelope purged (`isPurged()`) | **410** |
| `file` = `final` or `certificate` and envelope not completed | 404 |
| `file` = `final` / `certificate` | `final_path` / `certificate_path`, download name `‹verification_id›-‹file›.pdf` |
| any other `file` | must be the uuid of one of the envelope's `documents` (else 404); original name |

Before streaming it logs twice:

1. `AdminAction::log('envelope.file_access', 'envelope', $id, ['file' => …, 'reason' => …])` → `admin_actions`.
2. `AuditLog::record($envelope, 'admin_access', ['reason' => ≤300 chars, 'file' => …], null, 'admin', 'administrator #‹admin id›')` → the envelope's hash-chained audit trail (owner-visible, included in certificates/exports generated later).

Then `Vault::response($path, $name)` decrypts and streams with the vault's private, no-store headers. Nothing is written to disk unencrypted.

## Notes

- The grant is pulled (used once): each opening is logged separately and reopening needs the button (and its reason) again.
- Signature images are never offered here.
- Test: `AdminTest::test_break_glass_requires_a_reason_and_is_logged` (reason in the URL refused, short reason refused, grant works once, reason not in the URL).

# Envelope Editor

The draft editor `App\Livewire\Envelopes\Editor` (`/e/{uuid}/edit`, route `envelopes.edit`) and its browser field editor `ssEditor`. It covers the 4 steps, every public property and action, validation, the field types, routing, expiry and reminders, guest sender verification, and the Tayon and template entry points. Read it before changing anything on the draft-preparation screens.

---

## Access and loading

- `mount(Envelope $envelope)`:
  - **404** unless `isOwnedByVisitor()` and not purged.
  - A non-draft redirects to `envelopes.show`.
  - It loads the title, message, routing, expiry days (from `expires_at`, else `envelope.default_expiry_days` = 30), reminders (`reminder_max > 0`), reminder days, sender name and email (envelope → account → `Visitor::verifiedEmail()`), `useTayon` and the recipients.
  - An empty recipient list gets one blank signer.
- Start step: `?step=` (`documents`, `recipients`, `fields` or `send`). Otherwise `fields` if fields exist, else `recipients`.
- Every action reloads the envelope through `envelope()`: 404 if not owned, **409** if no longer a draft.
- The view is `resources/views/livewire/envelopes/editor.blade.php`. The step bar is `partials/steps-nav.blade.php` (buttons call `goTo`). pdf.js and `simplesign.js` load through `partials/pdf-assets.blade.php` (`@assets`).
- The header has **Delete draft** (`discard`). Guests also see "Drafts are kept for :d days without activity" (`retention.draft_days`).

## Public properties

| Property | Type / default | Notes |
|---|---|---|
| `uuid` | string, `#[Locked]` | envelope uuid |
| `step` | `recipients` | `documents`, `recipients`, `fields` or `send` |
| `title`, `message` | string | Send step |
| `routing` | `parallel` | `wire:model.live`; changing it renumbers (`updatedRouting`) |
| `recipients` | array of `{uuid, name, email, company, role, order, auth, color, tayon, template_role, suggestion?}` | |
| `expiryDays` | untyped, 30 | untyped so an emptied number input ("") validates instead of crashing |
| `reminders` | bool true | |
| `reminderFirst`, `reminderEvery` | untyped, 2 and 3 | |
| `senderName`, `senderEmail`, `senderCode` | string | guest identity |
| `codeSent` | bool | the code input is visible |
| `templateName` | string | prefilled with the title |
| `useTayon` | bool | save results to the Tayon CRM |

## Step 1: Documents

- Lists the documents in order. `moveDocument($uuid, ±1)` swaps `position`. `removeDocument($uuid)` asks for confirmation, refuses to remove the last document ("Upload another PDF before removing the last one."), then calls `EnvelopeService::removeDocument`.
- **Add another PDF** is the uploader (see [UPLOAD.md](UPLOAD.md)).
- **Import a PDF from Tayon** (accounts, `services.tayon.sign_enabled`) dispatches `tayon-open {mode: 'files', envelope}` to the `<livewire:tayon-panel />` on the page. That panel calls `addDocument(..., 'tayon')` and dispatches `documents-changed`, which `refreshDocuments()` (`#[On]`) listens for.

## Step 2: Recipients

| Action | Behaviour |
|---|---|
| `addRecipient($role = 'signer')` | Adds a blank signer or `cc` with the first unused colour. Its order is 1 in parallel, else the next number. The cap is `uploads.max_recipients` (25): toast "An envelope can have up to :n recipients." |
| `addMe()` | "I am signing too": fills the first blank row, or a new one, with the sender's name and email |
| `addTayonContact(array $contact)` | `#[On('tayon-contact-picked')]` from the Tayon panel. Skips duplicate emails, fills a blank row (name, email, company, `tayon` = contact uid) and sets `useTayon = true` |
| `removeRecipient($i)`, `moveRecipient($i, ±1)` | the move swaps rows and renumbers |
| `renumber()` (protected) | signers get 1…n (sequential) or 1 (parallel); cc rows get **99** |
| `saveRecipients($goNext = true)` | validates and persists (below); `goNext` moves to `fields` |
| `useSuggestion($i)` | applies the validator's "Did you mean …" address |
| `goTo($step)` | leaving `recipients` for `fields` or `send` saves first and stays on failure |

Per row there are name, email, company (optional), role (`signer` "Needs to sign" or `cc` "Gets a copy") and, for signers, identity (`link` "Email link" or `email_otp` "Email link + access code"). The routing toggle is **All at once** (`parallel`) or **In order** (`sequential`).

**`saveRecipients` validation:**
- Fully blank rows are skipped when more than one row exists. Template-role rows are never skipped.
- Name is required and at most 120 characters ("Enter the name.").
- Emails are lowercased and must be unique in the list ("This email is already in the list.").
- `EmailCheck::check($email)` runs the Tayon validator (see `docs/email/`). A bad address shows its message and stores `suggestion`.
- At least one signer with an email is required ("Add at least one signer.").

Errors use the keys `recipients.{i}.name`, `recipients.{i}.email` and `recipients`.

**Persist** (one transaction):
- Upserts recipients by uuid: `role` cc or signer, `auth` email_otp or link, `color % 8`, `tayon_contact_uid`.
- Deletes recipients that were removed, together with their fields.
- Deletes any fields owned by cc recipients.
- Saves `routing` and `last_activity_at`.

## Step 3: Fields (browser editor)

- The Blade block is `wire:ignore` with `x-data="ssEditor({docs, signers, fields, texts})"`.
- `docs` items have the shape `{uuid, name, pages, sizes, url: route('envelopes.document')}`. pdf.js renders pages lazily through an IntersectionObserver.
- The palette order is signature, initials, date, name, text, checkbox, email, company, dropdown, radio.
- **Workflow:**
  1. Pick the signer ("Fields for").
  2. Click a type, then click the page. Shift places several.
  3. Drag a field to move it; the corner handle resizes it (checkboxes stay square).
  4. Delete or Backspace removes a field; Escape cancels.
  5. The selected-field panel holds the owner, label (text, dropdown, radio, checkbox, company), required (all except date, name and email), choices (dropdown and radio) and the duplicate and remove buttons.
- **Default sizes** (points, from `PT` in `simplesign.js`):

| Field | Size (pt) |
|---|---|
| signature | 160×44 |
| initials | 64×38 |
| date | 92×20 |
| text | 170×20 |
| checkbox | 14×14 |
| name | 150×20 |
| email | 180×20 |
| company | 150×20 |
| dropdown | 140×20 |
| radio | 140×20 |

  Sizes are converted to page fractions. New dropdown and radio fields start with "Option 1" and "Option 2". Checkboxes start not required; everything else starts required.
- **Autosave:** `changed()` debounces 700 ms, then `flush()` calls `$wire.saveFields(fields)`. Status shows "Saving…" or "All changes saved". A pending save is flushed on `beforeunload`.

**`saveFields(array $fields): array`** replaces **all** of the envelope's fields in one transaction:
- It keeps at most `uploads.max_fields` (500) fields.
- It drops a field when its doc or signer uuid is unknown, its type is not in `Field::TYPES`, or its page is out of range.
- It clamps sizes: `w` 0.01–1, `h` 0.008–1, and `x`, `y` so the field stays on the page. Values are rounded to 6 decimals.
- `required` defaults to false for checkboxes and true for the rest.
- `label` is capped at 120 characters.
- `options` is kept only for dropdown and radio: `{choices}` with empties trimmed, at most 30 choices of 80 characters each.
- It keeps the browser uuid when it is a valid UUID.
- It returns `['saved' => n]`.

What signers do with each field type (auto-fill, validation) is in `docs/signing/`. In short:
- `name` and `email` always come from the recipient.
- `date` is the signing date: `m/d/Y` for `en`, `d/m/Y` otherwise, or `options.format`.
- `company` is prefilled from the recipient.
- `signature` and `initials` need an adopted mark.

## Step 4: Review & send

- **Form:**
  - title, message, "Expires in N days" (`expiryDays`), reminders;
  - "When completed, save the signed PDF and certificate to the signers' contacts in Tayon CRM" (`useTayon`), shown only when the account has a Tayon connection and integration is enabled;
  - sender name, and the sender email (guests);
  - Summary: document, page and field counts, routing, recipients;
  - the `problems` list (`sendProblems`, ignoring "Enter your name." while a name is typed);
  - **Send for signature** (disabled while there are problems) and **Save draft**;
  - for accounts, **Save as template**.
- **`saveSettings()`** (protected) validates:

```php
'title' => 'required|string|max:190',
'message' => 'nullable|string|max:5000',
'senderName' => 'required|string|max:120',
'expiryDays' => 'required|integer|min:1|max:'.config('simplesign.envelope.max_expiry_days'), // 120
'reminderFirst' => 'required|integer|min:1|max:30',
'reminderEvery' => 'required|integer|min:1|max:30',
```

  Then it saves:
  - `expires_at = now() + expiryDays`, at end of day;
  - the reminder days;
  - `reminder_max = reminders ? envelope.reminder_max (3) : 0`;
  - `tayon_connection_id` = the account's most recently used connection, when `useTayon` is on and integration is enabled;
  - `last_activity_at`.
- **`saveDraft()`** calls `saveSettings`, then toasts "Draft saved."
- **`send(EnvelopeService)`**:
  1. Turnstile for guests (`passesBotCheck('send', 'send')`). `<x-bot-protection action="send">` renders only for verified guests.
  2. `saveSettings`.
  3. A blocked sender email (`SenderFlag::isBlocked`) or blocked account adds a `send` error.
  4. `sendProblems()` errors are shown under `send`.
  5. `EnvelopeService::send()`; exceptions are reported and shown.
  6. Flash "Sent! We emailed the first signer(s)." or "Sent for a quick review before it is emailed." (held).
  7. Guests also get the **manage link** email (`Notifier::manageLink`).
  8. Redirect to `envelopes.show`.
  See [SENDING.md](SENDING.md).
- **`saveAsTemplate(Templates)`**: accounts only (403 otherwise). Validates `templateName` (required, ≤190), calls `Templates::fromEnvelope` and redirects to `templates.index`.
- **`discard()`** (Delete draft): `Lifecycle::purge($e, 'owner_discarded_draft')` (which stores that `delete_reason`), then `delete_requested_at`. Flash "Draft deleted." and redirect to `envelopes.index`.

## Guest sender verification (Send step)

Shown when `verified` is false (`sender_verified_at` and `sender_email` not both set). Accounts are verified at creation.

| Action | Behaviour |
|---|---|
| `requestSenderCode(Notifier)` | Turnstile (`sender_code`); `EmailCheck`; refused if `SenderFlag::isBlocked`. Rate limits: 8 per hour per IP (`sender-code:{ip}`) and 4 per 15 min per email. Creates a `sender_verifications` row with `code_hash = sha256(code ‖ APP_KEY)` and `expires_at = now + links.otp_ttl_minutes` (10), then `Notifier::senderCode` emails the 6-digit code |
| `verifySenderCode(AuditLog)` | Takes the latest unverified, unexpired row. Refused at `links.otp_max_attempts` (5): "The code expired. Request a new one." A wrong code increments `attempts`. Success sets `verified_at`, calls `Visitor::rememberVerifiedEmail($email)` (the `ss_sender` cookie, 30 days), sets `sender_email` and `sender_verified_at` on the envelope, and writes audit `sender_verified` |
| `changeSenderEmail()` | Guests: clears `sender_verified_at` and forgets the cookie |

## Render data

The view receives `envelope`, `signers`, `docs`, `fieldsJson`, `problems` (Send step only), `verified` and `tayonConnected`, and the page title is the envelope title.

## Tests

`EnvelopeFlowTest` drives the editor end to end (recipients, `saveFields`, sender code, send). `TemplatesAndTayonTest` covers save-as-template and the Tayon contact and PDF import.

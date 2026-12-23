# Templates

Reusable envelopes for accounts: PDFs plus roles plus fields saved once, then used to start new drafts. It covers the `App\Services\Templates` service, the `/templates` page and the template storage format. Reference it when changing save-as-template, use-template or the template list.

---

## Rules

- **Accounts only.** `/templates` is in the `auth` route group. `saveAsTemplate` in the Editor and Show components aborts with 403 for guests.
- A template keeps its **own encrypted copies** of the PDFs, at `templates/{template uuid}/{document uuid}.pdf` in the vault. Deleting or purging the source envelope does not affect the template, and deleting the template does not affect envelopes already sent.
- No signer identities are stored: only **roles** (named slots) with role type, order, auth and colour.

## `App\Services\Templates`

| Method | Does |
|---|---|
| `fromEnvelope(Envelope $e, string $name): Template` | Builds the roles, documents and fields JSON and creates the `templates` row (details below) |
| `use(Template $t): Envelope` | Creates a new draft with the template's documents, role slots and fields, and increments `uses` |
| `delete(Template $t): void` | `Vault::deleteDir('templates/{uuid}')`, then deletes the row |

**`fromEnvelope`** works in three parts.
- **Roles:** one per recipient. The key is `r1…rn`. The name is the recipient's `template_role` when set, otherwise "Signer :n" or "Copy recipient :n". Each role also stores `role`, `order` (`routing_order`), `auth` and `color`.
- **Documents:** each normalized PDF is copied (`Vault::toTemp`, then `putFile`) under the key `d1…dn`, with `name, path, sha256, upload_sha256, bytes, pages, page_sizes`.
- **Fields:** each field maps to `{role, doc, type, page, x, y, w, h, required, label, options}`. Fields whose role or document can't be mapped are dropped.

The template row is created with:

| Column | Value |
|---|---|
| `user_id` | `auth()->id()` |
| `name` | at most 190 characters |
| `message` | the envelope's message |
| `routing` | the envelope's routing, default `parallel` |

**`use`** works in four steps.
1. `EnvelopeService::createDraft($t->name)`. The draft gets `message`, `routing` and `template_id`.
2. For each document, a new vault copy is made at `{envelope uuid}/docs/{new uuid}.pdf`. A `documents` row is created with `source = template` and the hashes carried over, and an audit `document_added {source: template}` is written.
3. For each role, a `Recipient` is created with an empty `name` and `email`, the role's `role`, `routing_order`, `auth` and `color`, and `template_role = role name`.
4. The fields are recreated and linked to the new document and recipient ids.

The Editor then shows each role's name above its row. `saveRecipients` never skips template-role rows, so every role must be filled in before continuing.

## `/templates`: `App\Livewire\Templates\Index` (route `templates.index`)

The page lists the account's templates newest-updated first. Each card shows the name, the document, role and field counts, and the number of uses.

| Action | Behaviour |
|---|---|
| `useTemplate($uuid, Templates)` | `Templates::use`, then redirects to `/e/{uuid}/edit?step=recipients` |
| `startRename($uuid)`, `rename($uuid)` | Inline rename; `name` is required and at most 190 characters |
| `delete($uuid, Templates)` | Asks for confirmation ("Documents already sent are not affected"), then deletes. Toast "Template deleted." |

`mine($uuid)` scopes every lookup to `user_id = auth()->id()`, so another user's template returns 404.

The home page upload box (`partials/start-box.blade.php`) shows **Start from a template** when the account has at least one template.

## Tests

`TemplatesAndTayonTest::test_save_and_use_a_template`.

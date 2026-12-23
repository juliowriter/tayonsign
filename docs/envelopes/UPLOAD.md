# PDF Upload and Normalization

How PDFs enter an envelope: the upload endpoints, the browser uploader, size and page limits, the qpdf/pdfinfo checks and rewrite, and every rejection message. Reference it when changing upload limits, PDF handling or errors users see on upload.

---

## Endpoints (`App\Http\Controllers\UploadController`)

The browser sends **one PDF per request**, as multipart field `file`, with header `Accept: application/json` and the CSRF token.

| Route | Name | Middleware | Does |
|---|---|---|---|
| `POST /envelopes` | `envelopes.create` | `throttle:uploads` | Guests whose request looks scripted (`HumanCheck::looksScripted`) get **403** "Please upload from a web browser." ([../security/ABUSE-PROTECTION.md](../security/ABUSE-PROTECTION.md)). Validates the file, then normalizes it into a temp probe **before** creating anything. Then `createDraft(filename)` and `addDocument()`. Returns `{ok: true, redirect: <editor URL>}` |
| `POST /e/{envelope}/documents` | `envelopes.documents.add` | `throttle:uploads` | 404 unless `isOwnedByVisitor()`; 409 if not a draft; then `addDocument()`. Returns `{ok: true, document: <uuid>}` |

Errors return `{ok: false, error: "<translated message>"}` with HTTP 422, 413 (too large) or 409 (already sent).

The `uploads` limiter (in `AppServiceProvider`) allows 60/min per visitor and 600/hour per IP. The browser shows "Too many uploads. Wait a minute and try again." on a 429.

Pre-checks in `UploadController::file()`:
1. A file is present and `isValid()`. Otherwise: "The upload failed. Try again."
2. `size ≤ uploads.max_mb` (25 MB). Otherwise **413**: "The file is larger than :n MB."
3. The MIME type (finfo) is `application/pdf` or `application/x-pdf`. Otherwise: "Only PDF files can be uploaded."

## `EnvelopeService::addDocument($e, $path, $name, $source = 'upload')`

Used by uploads, the Tayon import (`TayonPanel::importFile`, source `tayon`) and, via its own copy logic, templates.

1. `assertDraft`. The envelope may hold at most `uploads.max_documents` (5): "An envelope can hold up to :n documents."
2. Size check again (`max_mb`).
3. `upload_sha256 = sha256(original file)`.
4. `PdfTools::normalize($path, $tmp)`: see below.
5. Vault write to `{envelope uuid}/docs/{doc uuid}.pdf`, encrypted. `sha256` is the hash of the normalized file.
6. `cleanName()`: strips control characters and slashes, caps at 180 characters and forces a `.pdf` suffix.
7. Inserts the `documents` row (`position = max + 1`, `pages`, `page_sizes`).
8. The envelope title becomes the filename without `.pdf` when it is the first document or the title is still "Untitled document".
9. `touchActivity()`; audit `document_added` `{name, pages, upload_sha256, sha256, source}`.

`removeDocument($e, $doc)` deletes the vault file, the document's fields and the row, and writes audit `document_removed`. The editor refuses to remove the last document.

## `App\Services\PdfTools`

The binaries come from `config('simplesign.pdf.qpdf')` (`SS_QPDF`, `/usr/bin/qpdf`) and `pdf.pdfinfo` (`SS_PDFINFO`, `/usr/bin/pdfinfo`). They run through `Process` with timeouts.

| Step | Command | Rejection (`PdfRejected` message) |
|---|---|---|
| Magic bytes | `%PDF-` must appear in the first 1024 bytes | "This file is not a PDF." |
| Password | `qpdf --requires-password in` (exit 0 = needs a user password) | "This PDF is password-protected. Remove the password and upload it again." |
| Structure | `qpdf --check in` (exit 0 or 3 = OK or warnings) | "This PDF is damaged and cannot be used. Try exporting it again as PDF." |
| Rewrite | `qpdf --decrypt --object-streams=disable --compress-streams=y --generate-appearances --flatten-annotations=all in out` | "This PDF could not be processed." |
| Info | `pdfinfo -f 1 -l 100000 out` | "This PDF could not be read." |
| Pages | `pages ≥ 1` | "This PDF has no pages." |
| Pages | `pages ≤ uploads.max_pages` (200) | "This PDF has more than :n pages." |

Why the rewrite:
- It drops owner-password restrictions.
- It disables object streams so FPDI can import the pages at finalization.
- It flattens form fields and annotations into the page, so every signer sees the same fixed content.
- JavaScript and actions never reach signers: pdf.js runs with scripting off, and FPDI imports page content only.

`PdfTools::info()` returns `['pages' => n, 'page_sizes' => [[w,h], …]]` in points, swapping w and h for pages rotated 90° or 270°. It falls back to Letter (612×792) when sizes cannot be parsed. `sha256($file)` is a helper.

`App\Services\PdfRejected` extends `RuntimeException`. Its message is always safe to show to the user.

## Browser side

- `resources/views/partials/start-box.blade.php` is the "Drop a PDF here" box on the home and use-case pages.
  - It is `x-data="ssUploader({url: route('envelopes.create'), maxBytes, texts})"`.
  - It accepts window-level drag and drop, shows "Free. No account needed. Up to :mb MB and :p pages.", and a "Start from a template" link for accounts that have templates.
- `resources/views/partials/upload-progress.blade.php` is the per-file progress list, with an error message and dismiss button.
- `window.ssUploader(opts)` in `public/js/simplesign.js`:
  - It queues files and sends them one XHR at a time.
  - It checks the `.pdf` extension or type and `maxBytes` before sending.
  - Progress is capped at 95% until the server answers.
  - A `redirect` in the response navigates away (first upload). Otherwise `opts.onDone(res)` runs.
- The editor's Documents step uses the same uploader against `envelopes.documents.add` while fewer than 5 documents exist. Its input accepts `multiple` files, and its `onDone` is `$wire.$refresh()`.

## Tests

`EnvelopeFlowTest::test_non_pdf_upload_is_rejected`. Every flow test also uploads real generated PDFs (`EnvelopeFlowTest::pdf($pages)`).

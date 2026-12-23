# Tayon client: interface, HTTP client, errors and fake

The PHP side of the Tayon CRM API: the `App\Services\Tayon\TayonSign` interface, the real `TayonSignClient` (requests, timeouts, retries, error mapping, rate limits), the `TayonException` kinds, and the `FakeTayonSign` demo implementation. Read before calling the CRM from new code or debugging a Tayon error.

---

## Interface `App\Services\Tayon\TayonSign`

All methods take the user's Integration Key as `$token` and throw `TayonException` on failure.

| Method | HTTP call (base `TAYON_SIGN_API_URL` + `/api/v1/sign`) | Returns |
|---|---|---|
| `me($token)` | `GET /me` | `data`: `account{name,…}`, `permissions{contacts_read, contacts_write, files_read, files_write}`, `max_upload_bytes` |
| `searchContacts($token, $search, $cursor = null, $limit = 20)` | `GET /contacts?search=&cursor=&limit=` (empty params dropped) | `['contacts' => [...], 'next_cursor' => ?string]` |
| `contact($token, $uid)` | `GET /contacts/{uid}` | contact array |
| `contactFiles($token, $contactUid)` | `GET /contacts/{uid}/files?type=pdf` | list of file arrays |
| `downloadFile($token, $fileUid, $dest, $maxBytes)` | `GET /files/{uid}` (metadata, size check) then `GET /files/{uid}/download` streamed to `$dest` | file metadata |
| `uploadContactFile($token, $contactUid, $path, $filename, $idempotencyKey)` | `POST /contacts/{uid}/files` multipart (`file` as `application/pdf`, `idempotency_key`, `source=simplesign`) | file array |
| `addNote($token, $contactUid, $text, $idempotencyKey)` | `POST /contacts/{uid}/notes` JSON `{note, idempotency_key}` | — |
| `addTags($token, $contactUid, $tags)` | `POST /contacts/{uid}/tags` JSON `{tags: [...]}` (no idempotency key: re-adding is a no-op server side) | — |
| `event($token, $contactUid, $type, $data, $idempotencyKey)` | `POST /contacts/{uid}/events` JSON `{type, data, idempotency_key}` | — |
| `upsertContact($token, $email, $name, $company = null)` | `POST /contacts` JSON `{email, first_name, last_name, company}` (name split on the first space; empty fields dropped) | contact array |

Shapes: contact `[uid, first_name, last_name, name, email, phone, company, tags]`; file `[uid, name, mime, bytes, created_at, source]`.

## `TayonSignClient` (real API)

- Constructed with the base URL (`config('services.tayon.sign_url')`); paths are `rtrim(base,'/').'/api/v1/sign'.$path`, uids are `rawurlencode`d.
- Every request: `Authorization: Bearer <key>`, `Accept: application/json`, `User-Agent: TayonSign/1.0 (+https://sign.tayon.app)`.
- JSON calls (`call()`): timeout 30 s, `retry(2, 300 ms)` **only on connection errors**; POST bodies as JSON.
- Download: timeout 60 s, streamed with Guzzle `sink` to the temp file; refused when metadata `bytes` or the downloaded size exceeds `$maxBytes` (the partial file is deleted).
- Upload: timeout 120 s, the file is streamed from disk (`fopen`).
- `unwrap()`: success requires HTTP 2xx **and** `success === true`; returns `data` (array).
- Connection failures become `TayonException('Tayon could not be reached…', 'error')`.

### Error mapping (`fail()`)

| HTTP | `kind` | Message shown to the user |
|---|---|---|
| 401 | `auth` | "Tayon did not accept this key. Check that it is an active Integration Key." |
| 403 | `forbidden` | API `error` text, or "This Tayon key does not have permission for this action." |
| 404 | `not_found` | "Not found in Tayon." |
| 413 | `too_large` | "This file is too large for Tayon." |
| 429 | `rate_limit` | "Tayon is busy. Try again in a moment." (`retryAfter` = `Retry-After` header) |
| other | `error` | API `error`/`message`, or "Tayon returned an error (:s)." |

All messages go through `__()` (translated in `lang/pt_BR.json`, `lang/es.json`).

### Rate limits

The API allows **120 GET/min and 60 POST/min per key** and answers 429 with `Retry-After`. The client does not sleep or retry on 429; interactive callers show the "Tayon is busy" message, and `PushToTayonJob` rethrows so the queue retries on its backoff (1, 5, 15, 60, 120 min). Avoid loops of many calls in one request (for example bulk contact lookups); the panel's search is debounced to 400 ms.

## `TayonException`

`App\Services\Tayon\TayonException extends RuntimeException` with `public readonly string $kind` (`auth | forbidden | not_found | rate_limit | too_large | error`) and `public readonly int $retryAfter`. Helpers: `isAuth()`, `isRateLimited()`.

## `FakeTayonSign` (demo / tests)

Bound when `TAYON_SIGN_FAKE=true`. Deterministic, no network:

- **Keys:** an empty token or one starting with `invalid` throws `auth`; anything else works.
- **`me`:** account "Demo Realty (demo mode)", all permissions, 25 MB.
- **Contacts:** 120 generated people, uids `demo` + 16-digit index (`demo0000000000000000` = Olivia Smith, `olivia.smith@example.com`, Sunrise Realty); emails `first.last[N]@example.com` (index suffix from 20 on); phones `+1 407 555 1xxx`; companies cycle through Sunrise Realty, Blue Harbor Homes, Acme Corp, Northwind, Keystone Properties, Lumen Studio, none. Search matches name/email/company; cursor = base64 of the offset.
- **Files:** each contact has one file `file-<contactUid>` "Purchase agreement (demo).pdf"; `downloadFile` generates a one-page TCPDF "Residential Purchase Agreement (demo)".
- **Writes:** `uploadContactFile` caches `fake-tayon:upload:<key>` for an hour and returns a fake file; notes, tags and events only check the token; `upsertContact` returns a demo contact by email or a new `new<md5>` uid.

## Adding an endpoint

1. The endpoint must exist in Tayon's API first, with the same envelope, status codes and idempotency rules.
2. Add the method to the interface, `TayonSignClient` (use `call()` so errors map consistently) and `FakeTayonSign`.
3. Cover it with the fake in a feature test.

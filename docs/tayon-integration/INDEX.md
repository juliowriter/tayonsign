# Tayon Integration

The optional Tayon CRM connection: Integration Key storage, the client and demo fake, contact picker, PDF import, and push-back after completion.

## Documents

| Document | Description |
|----------|-------------|
| [ABOUT.md](ABOUT.md) | What the integration does (pick contacts, import PDFs, save signed files back), accounts only, `TAYON_SIGN_ENABLED` / `TAYON_SIGN_FAKE` / `TAYON_SIGN_API_URL`, container binding, connection flow (encrypted key, masked display, disconnect), columns and audit event touched |
| [CLIENT.md](CLIENT.md) | `TayonSign` interface methods ↔ HTTP endpoints, `TayonSignClient` headers/timeouts/retries/streaming, HTTP status → `TayonException` kind and user message, 120 GET / 60 POST per minute rate limits and 429 handling, `FakeTayonSign` demo data, adding an endpoint |
| [FEATURES.md](FEATURES.md) | `TayonPanel` properties and actions (connect, search, pick, import, disconnect), editor hooks (`tayon-contact-picked`, `useTayon`, `tayon_connection_id`), `PushToTayonJob` steps, idempotency keys, retries/backoff and failure states, tests and manual end-to-end check |
| [LAUNCH.md](LAUNCH.md) | Opening TayonSign from Tayon's Apps menu (Doc Sign): `/tayon/connect` code exchange, find/create/confirm-once linking (`/tayon/link`), the automatic `tayon_launch` connection and which connection is in use, failure page, env vars, logs, tests |

## Quick Reference
- Tayon launch: Apps → Doc Sign → `/tayon/connect?code=` (exchange with `TAYON_LAUNCH_SECRET` at `TAYON_APP_URL`) (see [LAUNCH.md](LAUNCH.md))
- API base: `https://app.tayon.ai/api/v1/sign`, `Authorization: Bearer <Integration Key>`
- Rate limits per key: 120 GET/min, 60 POST/min, 429 + `Retry-After`; push job retries after 1, 5, 15, 60, 120 min
- Emergency off: `TAYON_SIGN_ENABLED=false` (+ `config:cache`, restart php-fpm and worker); demo: `TAYON_SIGN_FAKE=true`
- Keys stored encrypted in `tayon_connections.token`, never sent to the browser; idempotency keys `ss-<verification_id>-<recipient uuid>-{final,cert,note,event}`
- Email validation is a different Tayon service (its own URL and key): see `docs/email/`

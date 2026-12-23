# Architecture overview

What TayonSign is, the stack, the main flows end to end, and a map of every class under `app/` with its role. Read this first when you need to find where something lives.

---

## What the app is

TayonSign (`sign.tayon.app`) is a free e-signature tool by Tayon:

1. A sender uploads a PDF.
2. The sender adds signers and fields.
3. The signers are invited by email and sign without an account.
4. The completed PDF is stamped and gets a Certificate of Completion.
5. The PDF is sealed: PAdES with an RFC 3161 timestamp.
6. A public page at `/verify/{ID}` lets anyone check it.

Accounts are optional:
- **Guests** verify their email with a 6-digit code before they send.
- **Accounts** add templates, history across browsers, the Tayon CRM connection and "Export everything".

## Stack

| Layer | Technology |
|---|---|
| Framework | Laravel 12, PHP 8.3 |
| UI | Livewire 3 (Alpine bundled), Blade, Tayon theme (Bootstrap 4) + `public/css/simplesign.css` + `public/js/simplesign.js` |
| Build | **None.** No Vite or npm; all assets are static files in `public/` |
| DB | MariaDB or MySQL; sqlite in-memory in tests |
| Queue | `database` driver; supervisor program `simplesign-queue` runs `queue:work --queue=mail,pdf,default` |
| Scheduler | cron `schedule:run` every minute (user nginx); jobs in `routes/console.php` |
| PDF | qpdf + pdfinfo (normalize/inspect), FPDI + TCPDF (stamping, certificate), pyHanko venv `/opt/simplesign/pyhanko` (PAdES seal) |
| Composer extras | `setasign/fpdi`, `tecnickcom/tcpdf`, `chillerlan/php-qrcode` (verify QR on the certificate) |
| Self-hosted JS | pdf.js 3.11, signature_pad, SweetAlert2, ApexCharts (admin dashboard); signature fonts in `public/fonts/signature` |
| Email | Rexset HTTP API (`RexsetMailer`), never SMTP |
| External | Cloudflare Turnstile, Tayon email validator (optional), Tayon CRM API (optional), DigiCert/FreeTSA (timestamps) |

## Main flows

| Flow | Path through the code |
|---|---|
| Upload | Browser `ssUploader` → `POST /envelopes` (`UploadController::create`) → `EnvelopeService::createDraft` + `addDocument` → `PdfTools::normalize` → `Vault::putFile` |
| Prepare | `/e/{uuid}/edit` → `Livewire\Envelopes\Editor`: steps documents → recipients → fields (`ssEditor`, `saveFields`) → send |
| Send | `Editor::send` → guest email code (`requestSenderCode`/`verifySenderCode`) → `EnvelopeService::send` → `AbuseGuard::reviewReason` (held or sent) → `Notifier::invite` / `ccNotice` / `manageLink` |
| Sign | `/s/{token}` → `Livewire\Sign\Session`: optional OTP → `consent` → `adopt` → `finish` → `EnvelopeService::finishSigning` → `inviteNext` or `FinalizeEnvelopeJob` |
| Complete | `FinalizeEnvelopeJob` (queue `pdf`) → `Finalizer::buildDocument` → `Sealer::seal` (pyHanko + TSA) → `Finalizer::buildCertificate` → vault → `Notifier::completed` → `PushToTayonJob` |
| Verify | `/verify/{ID}` → `VerifyController::show` (hashes, masked signers, `AuditLog::verify`, seal status); file hashed in the browser by `ssVerify` |
| Lifecycle | Scheduler → `Lifecycle::sendReminders`, `expire`, `finalizeWatchdog`, `retention`; `AuditLog::checkpoint` |
| Email | `Notifier::*` → `email_log` row → `SendMailJob` (queue `mail`) → `RexsetMailer::deliver` |

The details of each flow are in the matching category: `docs/envelopes/`, `docs/signing/`, `docs/evidence/`, `docs/email/`.

## Directory map

### `app/Http/Controllers`
| Class | Role |
|---|---|
| `Controller` | Empty base class |
| `UploadController` | `create` (new draft from one PDF) and `add` (one more PDF to a draft); one file per request, JSON response |
| `FileController` | Every document download: `ownerDocument`, `ownerDownload` (final/certificate/audit), `signerDocument`, `signerDownload`, `participantDownload` (signed URL), `export`; `auditJsonFor` builds `audit.json` |
| `VerifyController` | `lookup` (form POST), `show` (`/verify/{ID}`), `requestCopy` (fresh links to a participant), `caCertificate` (`/trust/simplesign-ca.pem`, bundle of current and legacy CA certificates) |
| `MarketingController` | `page` (every `Seo::PAGES` route), `sitemap`, `llms`, `llmsFull` |
| `PublicController` | `magic` (guest sender magic link), `reportForm`/`report` (abuse report), `unsubscribeForm`/`unsubscribe` (suppressions) |
| `AdminFileController` | `show`: break-glass content access for admins with a written reason, logged twice |

### `app/Http/Middleware`
`AdminOnly`, `EnsureGuestToken`, `EnsureNotBlocked`, `LegacyHostRedirect`, `SecurityHeaders`, `SeoHeaders`, `SetLocale`. See [MIDDLEWARE.md](MIDDLEWARE.md).

### `app/Jobs`
| Class | Queue | Role |
|---|---|---|
| `SendMailJob` | `mail` | Sends one `email_log` row through `RexsetMailer`, with backoff on 429 and 5xx |
| `FinalizeEnvelopeJob` | `pdf` | Stamp → certificate → seal + timestamp → hashes → vault → completed (unique per envelope) |
| `PushToTayonJob` | default | After completion: files, note, tags and the `document_signed` event on each signer's Tayon contact (idempotent) |
| `ExportJob` | default | "Export everything" ZIP for an account (final PDFs, certificates, `audit.json`) |

### `app/Livewire`
| Component | Route | Role |
|---|---|---|
| `Envelopes\Index` | `/documents` | Sender dashboard (tabs, search); guests can ask for a manage link (`sendLink`) or forget a verified email |
| `Envelopes\Editor` | `/e/{uuid}/edit` | Draft wizard: documents, recipients (order, Tayon contacts, "add me"), fields, message/expiry/reminders, sender verification, send, save as template, discard |
| `Envelopes\Show` | `/e/{uuid}` | Status, timeline and downloads; `remind`, `void`, `requestDelete`/`cancelDelete`, `signNow` (sender is a signer), `retryTayon`, `saveAsTemplate` |
| `Sign\Session` | `/s/{token}` | Signer page (layout `layouts.sign`): `sendOtp`/`verifyOtp`, `consent`, `adopt`, `finish`, `decline` |
| `Templates\Index` | `/templates` | List, use, rename and delete templates (accounts only) |
| `TayonPanel` | modal in the editor | Connect a Tayon key, search and pick CRM contacts, import a contact's PDF, disconnect |
| `Account\Profile` | `/account` | Profile, password, Tayon connections, export, delete account |
| `Auth\Login`, `Register`, `ForgotPassword`, `ResetPassword` | `/login` … | Auth pages (layout `layouts.auth`), with bot protection |
| `Admin\Dashboard`, `Envelopes`, `EnvelopeShow`, `Abuse`, `Emails`, `Health`, `Users`, `UserShow`, `Promos` | `/admin/*` | Admin area (see `docs/admin/`) |
| `Concerns\ProtectsForm` | trait | Turnstile + honeypot (`website`) + minimum form time; `passesBotCheck('action')`; pairs with `<x-bot-protection>` |

### `app/Models`
| Model | Table | Note |
|---|---|---|
| `Envelope` | `envelopes` | Route key `uuid`; status constants (`DRAFT`, `SENT`, `HELD`, `COMPLETED`, `DECLINED`, `VOIDED`, `EXPIRED`); `verifyUrl`, `currentRoutingOrder`, `statusLabel` |
| `Document` | `documents` | One PDF of an envelope (vault path, sha256, pages, page sizes) |
| `Recipient` | `recipients` | Signer or cc; `issueToken` (48-char link, sha256 stored), `findByToken`, `colorHex` |
| `Field` | `fields` | Normalized 0–1 position on a page, type, value; `typeLabel`, `typeIcon` |
| `Signature` | `signatures` | Adopted signature or initials image (in the vault) |
| `AuditEvent` | `audit_events` | Append-only (the model throws on update and delete; DB triggers too) |
| `AuditCheckpoint` | `audit_checkpoints` | Daily digest, append-only |
| `Disclosure` | `disclosures` | Versioned ESIGN disclosure (`current()`, `html()`) |
| `SenderVerification` | `sender_verifications` | Guest sender email code |
| `RecipientOtp` | `recipient_otps` | Signer one-time access code |
| `EmailLog` | `email_log` | Every email sent or queued; body encrypted, redacted after delivery (`redact`, `CODE_TYPES`) |
| `EmailCheck` | `email_checks` | Cached validator verdicts |
| `Suppression` | `suppressions` | "Stop emails from this sender" (can be undone on the same page); `blocks(recipient, sender)` |
| `AbuseReport` | `abuse_reports` | Reports from email links |
| `SenderFlag` | `sender_flags` | Blocked or trusted sender emails; `isBlocked`, `isTrusted` |
| `RetentionNotice` | `retention_notices` | Deletion notices sent ahead of purges |
| `Export` | `exports` | Account export ZIPs |
| `Template` | `templates` | Reusable PDF + roles + fields (route key `uuid`) |
| `TayonConnection` | `tayon_connections` | Encrypted Tayon Integration Key per user; `maskedToken` |
| `PromoSlot` | `promo_slots` | Sidebar and home promo boxes; `forKey`, `isVisible`, `sources` |
| `AdminAction` | `admin_actions` | Admin audit log (break-glass, block, release …); `AdminAction::log()` |
| `User` | `users` | `is_admin`, `status`, `locale`; `isBlocked` |
| `Concerns\OwnedByVisitor` | trait | `scopeOwnedByVisitor`, `isOwnedByVisitor`, `fillOwner`: owner is `user_id`, the `ss_guest` token, or a verified guest `sender_email` |

Columns are in `docs/database/`.

### `app/Services`
| Class | Role |
|---|---|
| `EnvelopeService` | State machine: `createDraft`, `addDocument`, `removeDocument`, `sendProblems`, `send`, `release`, `inviteNext`, `remind`, `recordView`, `consent`, `adopt`, `finishSigning`, `decline`, `void`, `expire`, `newVerificationId` |
| `Vault` | The **only** way files are read or written: per-file key wrapped by `SS_VAULT_KEY`, libsodium secretstream |
| `AuditLog` | `record` (hash chain), `verify`, `checkpoint` |
| `PdfTools` | `normalize` (qpdf check + rewrite), `info` (pdfinfo), `sha` |
| `PdfRejected` | Exception whose message is safe to show the user |
| `Finalizer` | `buildDocument` (stamp values + footer + certificate pages), `buildCertificate` (standalone certificate with final hash); view `pdf/certificate` |
| `Sealer` | `seal` / `validate` via `ops/seal/seal.py` (pyHanko); `enabled`, `caCertificatePath` |
| `Notifier` | Every email (view `emails/message`); `maskEmail` |
| `RexsetMailer` | Rexset API client (`deliver`, `send`) |
| `AbuseGuard` | `reviewReason`: velocity and content checks before sending → held |
| `Lifecycle` | `sendReminders`, `expire`, `finalizeWatchdog`, `retention`, `requestDeletion`, `purge` |
| `Templates` | `fromEnvelope`, `use`, `delete` |
| `Tayon\TayonSign` | Interface for the CRM API (`me`, `searchContacts`, `contact`, `contactFiles`, `downloadFile`, `uploadContactFile`, `addNote`, `addTags`, `event`, `upsertContact`) |
| `Tayon\TayonSignClient` / `FakeTayonSign` | Real HTTP client / deterministic demo CRM |
| `Tayon\TayonException` | Error kinds (`isAuth`, `isRateLimited`) |
| `Tayon\EmailValidator` | Interface `check(email)` |
| `Tayon\ContactApiEmailValidator` / `FakeEmailValidator` | contact-api client (fails open) / local stand-in |

### `app/Support`
| Class | Role |
|---|---|
| `Visitor` | Current identity: `userId`, `guestToken` (cookie `ss_guest`), `verifiedEmail` (encrypted cookie `ss_sender`), `rememberVerifiedEmail`, `forgetVerifiedEmail`, `reset` |
| `GuestClaim` | `claim`: moves guest envelopes into the account on login or sign-up |
| `HumanCheck` | One Turnstile pass per session (`markHuman`, `isHuman`, `required`, TTL 180 min); `looksScripted` (refuses script-like guest uploads in `UploadController::create`), `logBlocked` |
| `Turnstile` | `enabled`, `siteKey`, `verify` (passes when no secret is configured) |
| `EmailCheck` | `check`: cached front door to the validator (valid 30 d, bad 7 d, fail-open 1 h) |
| `AuditText` | Human-readable `label`/`detail` of audit events |
| `Seo` | Public pages: `PAGES`, `USECASES`, `ARTICLES`, `LEGAL`, `url`, `canonical`, `alternates`, `meta`, `jsonLd`, `sitemap`, `robots`, `indexable` … |
| `Promo` | Promo slot definitions (`SLOTS`, `LOCALES`), `link`, `defaultHtml` |

### `app/Providers`
`AppServiceProvider`: container bindings, forced https scheme, named rate limiters (see [ROUTES.md](ROUTES.md)).

### Other folders
| Path | Contents |
|---|---|
| `routes/web.php` | All HTTP routes ([ROUTES.md](ROUTES.md)) |
| `routes/console.php` | `simplesign:*` artisan commands and the schedule |
| `config/simplesign.php` | Limits, velocity, envelope defaults, link TTLs, retention, vault, pdf tools, seal, Turnstile, legacy hosts |
| `config/services.php` | `tayon` (validator, CRM API) and `rexset` |
| `database/migrations` | users/cache/jobs, `promo_slots`, `create_simplesign_tables` (everything else + MariaDB triggers), `default_routing_parallel` |
| `resources/views` | `layouts`, `livewire/*`, `marketing`, `verify`, `public`, `emails`, `pdf/certificate`, `partials`, `components/bot-protection` |
| `resources/disclosures/{en,pt_BR,es}.md` | ESIGN consumer disclosure text (auto-versioned) |
| `lang/pt_BR.json`, `lang/es.json`, `lang/{en,pt_BR,es}/marketing.php` | Translations |
| `ops/seal` | `init-ca.sh` (CA and seal certificate), `seal.py` (pyHanko sign/validate) |
| `storage/app/private/vault` | Encrypted documents (never synced or committed) |

## Service container bindings

Registered in `AppServiceProvider::register()`:

| Abstract | Concrete | Switch |
|---|---|---|
| `App\Services\Tayon\TayonSign` | `FakeTayonSign` or `TayonSignClient(config('services.tayon.sign_url'))` | `TAYON_SIGN_FAKE` (`services.tayon.sign_fake`) |
| `App\Services\Tayon\EmailValidator` | `FakeEmailValidator` or `ContactApiEmailValidator(services.tayon.api_url, services.tayon.validate_token)` | `TAYON_VALIDATE_EMAIL_FAKE` (`services.tayon.validate_fake`) |

Everything else is resolved by autowiring. Services have no state between requests, except `Visitor`, which is static and reset by `EnsureGuestToken` on every request.

`boot()` also forces the `https` URL scheme when `APP_URL` starts with `https://`. This matters behind Cloudflare and nginx.

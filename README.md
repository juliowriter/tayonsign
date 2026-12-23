<p align="center">
  <a href="https://sign.tayon.app"><img src="public/images/og-en.png" alt="TayonSign: free electronic signatures" width="720"></a>
</p>

# TayonSign

**Free, open-source electronic signatures.** Upload a PDF, add signers, send it by email. Nobody needs an account to sign, and every completed document comes with evidence anyone can check.

[**Try it at sign.tayon.app**](https://sign.tayon.app) · [Português](https://sign.tayon.app/pt-br) · [Español](https://sign.tayon.app/es) · [How it works](https://sign.tayon.app/how-it-works)

![License: AGPL v3](https://img.shields.io/badge/license-AGPL--3.0-6366f1) ![PHP 8.3](https://img.shields.io/badge/PHP-8.3-777bb4) ![Laravel 12](https://img.shields.io/badge/Laravel-12-ff2d20) ![Livewire 3](https://img.shields.io/badge/Livewire-3-fb70a9)

## Features

**Sending**
- One or more PDFs per request, with signers in order or all at once, plus people who only get a copy
- Signature, initials, date, name, email, company, text, checkbox, dropdown and choice fields
- Reminders, expiry dates, decline, and an optional one-time code per signer
- Send as a guest after confirming your email, or use a free account for templates, history and export

**Signing**
- Works in the browser on phones and computers: draw, type or upload a signature
- Electronic-records consent and disclosure, modeled on the US ESIGN Act and UETA, with a paper-copy option

**Evidence**
- PAdES digital seal with an RFC 3161 trusted timestamp
- Append-only audit trail where each event is chained to the previous one by hash
- Certificate of Completion added to the signed PDF
- Public verification page that checks a PDF in the browser, without uploading it

**Operations**
- Every stored file is encrypted with its own key
- Abuse protection: Cloudflare Turnstile, rate limits, content checks and a review queue
- Admin area with statistics, email log and system health; admins see metadata, not documents
- English, Brazilian Portuguese and Spanish

## How it works

```mermaid
flowchart LR
    A[Upload PDF] --> B[Add signers and fields]
    B --> C[Email a personal link]
    C --> D[Consent and sign]
    D --> E[Stamp and add certificate]
    E --> F[Seal and timestamp]
    F --> G[Everyone gets a copy]
    F --> H[Public verification page]
```

## Before you self-host

- **Email uses one provider.** All mail goes through the [Rexset](https://rexset.com) HTTP API. Without an API key no email is sent, so nobody can sign or confirm their address. To use another provider, change [`app/Services/RexsetMailer.php`](app/Services/RexsetMailer.php): it has a single `deliver()` method.
- **The seal is self-issued by default.** It proves the file has not changed, but Adobe Reader will not show the signer as trusted. For that you need a document-signing certificate from a recognized authority.
- **The legal texts are ours.** The service terms, disclosures and marketing pages (`resources/disclosures`, `lang/*/marketing.php`) name Tayon. Replace them, and have a lawyer review yours. Nothing in this project is legal advice.

## Quick start

You need PHP 8.3 with the `gd`, `sodium`, `mbstring`, `xml`, `zip` and `pdo_sqlite` or `pdo_mysql` extensions, [Composer](https://getcomposer.org), `qpdf`, and `pdfinfo` (from poppler-utils). There is no JavaScript build step.

```bash
git clone https://github.com/juliowriter/tayonsign.git
cd tayonsign
composer install
cp .env.example .env
php artisan key:generate
sed -i "s|^SS_VAULT_KEY=.*|SS_VAULT_KEY=$(openssl rand -base64 32)|" .env
touch database/database.sqlite
php artisan migrate
php artisan serve
```

Open http://localhost:8000. In a second terminal, run the queue worker, which sends email and finishes documents:

```bash
php artisan queue:work --queue=mail,pdf,default
```

To make yourself an admin, register an account and run `php artisan simplesign:make-admin you@example.com`.

> **Back up `SS_VAULT_KEY` and never change it.** Stored documents cannot be decrypted without it.

## Configuration

Settings live in `.env`; [`.env.example`](.env.example) and [`config/simplesign.php`](config/simplesign.php) list them, and the [configuration reference](docs/environments/CONFIGURATION.md) explains each one.

| Setting | Purpose |
|---|---|
| `APP_URL` | Public address, used in links, canonical tags and the seal |
| `DB_*` | Database. SQLite is fine for a trial; use MariaDB or MySQL in production |
| `SS_VAULT_KEY` | Encrypts stored files (32 random bytes in base64) |
| `REXSET_EMAIL_API_KEY`, `MAIL_FROM_ADDRESS` | Email delivery and sender |
| `TURNSTILE_SITE_KEY`, `TURNSTILE_SECRET_KEY` | Cloudflare Turnstile. Empty turns the check off, so set them on a public site |
| `SS_SEAL_ENABLED`, `SS_SEAL_DIR`, `SS_PYTHON`, `SS_TSA_URLS` | PDF sealing (below) |
| `SS_*_RCPT_HOUR`, `SS_*_RCPT_DAY`, `SS_SAME_DOC_DAY` | Sending limits before a request is held for review. Choose your own values |
| `TAYON_*` | Optional [Tayon](https://tayon.ai) CRM and email-validation integrations, off by default |

### PDF sealing

Sealing uses [pyHanko](https://github.com/MatthiasValvekens/pyHanko). As root:

```bash
python3 -m venv /opt/simplesign/pyhanko
/opt/simplesign/pyhanko/bin/pip install pyhanko
SEAL_ORG="Your Company" SEAL_CONTACT="sign@example.com" ops/seal/init-ca.sh /etc/simplesign "Your Company"
```

Then set `SS_SEAL_ENABLED=true`. The script gives read access to the `nginx` group, so change that if your PHP runs as another user. Move `ca-key.pem` offline afterwards: it is only needed to issue a new certificate.

### Production

Run the scheduler every minute. It handles reminders, expiry, retention and audit checks:

```cron
* * * * * www-data cd /path/to/tayonsign && php artisan schedule:run >> /dev/null 2>&1
```

Keep the queue worker running with Supervisor or systemd:

```ini
[program:tayonsign-queue]
command=php /path/to/tayonsign/artisan queue:work --queue=mail,pdf,default --tries=8 --timeout=900 --max-time=3600
user=www-data
autorestart=true
stopwaitsecs=900
```

Serve only the `public/` folder, over HTTPS. Allow uploads of at least 30 MB in your web server and PHP.

The [setup guide](docs/environments/SETUP.md) has the full steps with an nginx example, and there are pages on [deployment](docs/environments/DEPLOYMENT.md) and [backups](docs/environments/BACKUP-RECOVERY.md).

## Tests

```bash
php artisan test
```

The tests use an in-memory database and fake every outside service. The sealing test is skipped when pyHanko and its keys are not installed.

## Project layout

| Path | Contents |
|---|---|
| `app/Livewire` | Editor, signing page, documents, account and admin screens |
| `app/Services` | Envelope lifecycle, vault, audit log, finalizing, sealing, email, abuse checks |
| `app/Support` | SEO, human check, email check and other helpers |
| `docs` | How everything works inside ([start here](docs/README.md)) |
| `ops/seal` | pyHanko sealing script and certificate setup |
| `tests/Feature` | Test suite |

Some internal names still say `simplesign`, the project's first name.

## Contributing

Issues and pull requests are welcome. Please keep these rules:

- Read the [coding conventions](docs/development/CONVENTIONS.md).
- Run `php artisan test` and add tests for behavior you change.
- Put user-facing text through `__()` and add it to `lang/pt_BR.json` and `lang/es.json`.
- Read and write documents only through `App\Services\Vault`, and record audit events only with `AuditLog::record()`.

Found a security problem? Please report it privately: see [SECURITY.md](SECURITY.md).

## License

[GNU AGPL v3.0](LICENSE). If you run a modified version as a service, you must offer its source code to your users. Bundled libraries are listed in [THIRD-PARTY-NOTICES.md](THIRD-PARTY-NOTICES.md).

The Tayon and TayonSign names and logos are not covered by this license. Please use your own name and logo for a public service based on this code.

---

Made by [Tayon](https://tayon.ai), CRM and AI automation for small businesses.

# TayonSign documentation

How TayonSign works inside, for developers and self-hosters. Start with the [main README](../README.md) for a quick start. Each folder has an `INDEX.md` that lists its documents.

| Section | Covers |
|---|---|
| [Architecture](architecture/INDEX.md) | Stack, class map, routes, middleware, front end |
| [Database](database/INDEX.md) | Tables, triggers, enums, Eloquent models |
| [Envelopes](envelopes/INDEX.md) | Upload, editor, sending, templates, reminders, expiry, retention |
| [Signing](signing/INDEX.md) | The signer's journey, codes, consent, downloads |
| [Evidence](evidence/INDEX.md) | Finalizing, PAdES sealing, audit trail, encrypted vault, verification page |
| [Security](security/INDEX.md) | Threat model, access control, abuse protection, ESIGN/UETA mapping, HTTP hardening |
| [Accounts](accounts/INDEX.md) | Guests, accounts, login, profile |
| [Email](email/INDEX.md) | Mail pipeline, every message, address validation, opt-outs |
| [Admin](admin/INDEX.md) | Admin pages, break-glass file access, promo boxes |
| [Tayon integration](tayon-integration/INDEX.md) | Optional CRM connection |
| [SEO and languages](seo-marketing/INDEX.md) | Public pages, sitemap, translations |
| [Environments](environments/INDEX.md) | Setup, configuration, queue and scheduler, deployment, backups |
| [Development](development/INDEX.md) | Conventions, tests, troubleshooting |

Examples assume nginx and PHP-FPM running as the `nginx` user, Supervisor for the queue worker, and `sign.example.com` as your host. Adjust them to your system. "Prod" and "dev" mean your production and development servers.

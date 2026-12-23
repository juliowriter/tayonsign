# Development

How to work on the TayonSign codebase: the coding rules, the test suite, and the known pitfalls with their fixes.

## Documents

| Document | Description |
|----------|-------------|
| [CONVENTIONS.md](CONVENTIONS.md) | Coding rules: `__()` translations and lang files, Vault-only files, AuditLog-only events, Notifier-only emails, ownership (`ownedByVisitor`, 404 rule), Livewire/Blade patterns (`@error`, `ProtectsForm`, no inline scripts in re-renders, no nested `@php()`), CSS tokens, config/env, server habits |
| [TESTING.md](TESTING.md) | Running `php artisan test`, the `phpunit.xml` environment (sqlite, sync queue, fakes, seal off), shared helpers in `EnvelopeFlowTest`, every test file and test method with what it covers, how to add a test |
| [TROUBLESHOOTING.md](TROUBLESHOOTING.md) | Symptom → cause → fix for deploys (chown, php-fpm restart, SELinux), Livewire/front end (silent buttons, dark-theme text, Turnstile timing, asset cache), hosts and signed URLs, tests, Rexset/Tayon/TSA failures |

## Quick Reference
- `php artisan test`, then `chown -R nginx:nginx storage bootstrap/cache`.
- Restart (never reload) php-fpm after code changes. Restart the `simplesign-queue` worker too.
- In scripts use `/bin/cp -f` and `/bin/mv -f`: `cp`/`mv` are interactive aliases here.
- Every validated property needs a visible `@error`. Put `<x-bot-protection>` above the submit button.
- After CSS/JS edits, bump `asset_version` in `config/app.php`.

# Environments

Installing, configuring, running, deploying and backing up TayonSign.

## Documents

| Document | Description |
|----------|-------------|
| [SETUP.md](SETUP.md) | Server requirements (PHP extensions, qpdf, poppler, pyHanko venv), first production install: database and `TRIGGER` privilege, `.env`, seal keys, nginx, worker, cron, admin user; outbound dependencies; local run |
| [CONFIGURATION.md](CONFIGURATION.md) | Every env var (APP_*, SS_*, TURNSTILE_*, REXSET_*, MAIL_FROM_*, TAYON_*, DB/session/cache/queue) with default, meaning and config key; fixed keys of `config/simplesign.php` (limits, expiry, reminders, link TTLs, retention); where bindings and rate limiters live |
| [SCHEDULER-QUEUE.md](SCHEDULER-QUEUE.md) | Queue worker (queues mail, pdf, default), each job's queue/tries/backoff/timeout, cron + Laravel schedule (reminders, expire, finalize-watchdog, retention, checkpoint, verify-chains, prune-failed), `simplesign:make-admin` |
| [DEPLOYMENT.md](DEPLOYMENT.md) | Safe order of steps for an update, what must never be overwritten, pitfalls table |
| [BACKUP-RECOVERY.md](BACKUP-RECOVERY.md) | What to back up together (database with triggers, vault, seal keys, `.env`), recovery order, partial failures (seal key, TSA, mail, vault key) |

## Quick Reference
- After artisan as root: `chown -R nginx:nginx storage bootstrap/cache`; after code changes: restart php-fpm (not reload) and the queue worker
- `SS_VAULT_KEY` must never be lost or changed: no stored document can be decrypted without it
- Leave `SS_LEGACY_HOSTS` empty unless an old domain should redirect to `APP_URL`

# Queue worker, scheduler and artisan commands

How background work runs: the supervisor queue worker and its queues, the jobs on each queue, the cron-driven Laravel scheduler, and every custom artisan command (`routes/console.php`). Read when a job is stuck, an email or seal is late, or a command needs adding.

---

## Queue worker

Supervisor program (called `simplesign-queue` in these docs), running as the PHP user (`nginx`), one process:

```
php artisan queue:work database --queue=mail,pdf,default --sleep=2 --tries=8 --timeout=900 --max-time=3600
```

- Connection `database` (tables `jobs`, `failed_jobs`). Queues are drained in priority order: `mail` first, then `pdf`, then `default`.
- `--max-time=3600` recycles the worker hourly; restart the worker after every deploy.
- `stopwaitsecs=900` lets a running seal/export finish on stop.

| Job | Queue | Tries | Backoff (s) | Timeout | Dispatched by |
|---|---|---|---|---|---|
| `SendMailJob` | `mail` | 6 | 30, 120, 600, 1800, 3600 | default | `Notifier::queue()` for every email; Admin → Email log "Retry" |
| `FinalizeEnvelopeJob` | `pdf` | 8 | 30, 60, 300, 900, 1800, 3600, 7200 | 600 | `EnvelopeService` after the last signature; `simplesign:finalize-watchdog` |
| `PushToTayonJob` | `default` | 6 | 60, 300, 900, 3600, 7200 | default | `FinalizeEnvelopeJob` when the envelope has a Tayon connection; "Retry" on the envelope page |
| `ExportJob` | `default` | worker default (8) | — | 1800 | Account → Export everything |

A job's own `$tries`/`backoff()` override the worker flags. `SendMailJob` only retries temporary Rexset failures (429/5xx/network) and marks the `email_log` row `failed` otherwise.

Useful commands:
```bash
supervisorctl status simplesign-queue
php artisan queue:failed            # list failed jobs
php artisan queue:retry all         # retry them
php artisan tinker --execute="echo DB::table('jobs')->count();"
```
Admin → System health shows pending jobs older than 10 min, failed jobs in the last 24 h and envelopes stuck finalizing.

## Scheduler

Cron runs the Laravel scheduler every minute as `nginx`:
```
* * * * * nginx cd <app> && /usr/bin/php artisan schedule:run >> /dev/null 2>&1
```
| Command | Schedule (server time, UTC) | What it does (`App\Services\Lifecycle` / `AuditLog`) |
|---|---|---|
| `simplesign:reminders` | hourly, `withoutOverlapping` | `Lifecycle::sendReminders()`: emails due reminders to pending signers (each reminder issues a new signing link; the old one stops working) up to `reminder_max` |
| `simplesign:expire` | every 15 min, `withoutOverlapping` | `Lifecycle::expire()`: sent envelopes past `expires_at` → `expired`, links cleared, sender notified |
| `simplesign:finalize-watchdog` | every 10 min, `withoutOverlapping` | `Lifecycle::finalizeWatchdog()`: re-queues `FinalizeEnvelopeJob` for sent envelopes where every signer signed but nothing changed for 15 min (e.g. TSA outage) |
| `simplesign:retention` | daily 04:10, `withoutOverlapping` | `Lifecycle::retention()`: 7-day deletion notices for inactive drafts (30 d) and closed envelopes (90 d), due purges (tombstone kept), owner-deleted grace expiry, expired exports, temp-file sweep. Prints a JSON summary |
| `simplesign:checkpoint {day?}` | daily 00:20 | `AuditLog::checkpoint()` for yesterday (UTC): digest over all audit events of the day, chained to the previous checkpoint, written to `audit_checkpoints` + log. Idempotent ("already checkpointed") |
| `simplesign:verify-chains` | weekly, Sunday 05:00 | `AuditLog::verify()` on every envelope; prints broken chains, exits 1 if any |
| `queue:prune-failed --hours=720` | daily | drops failed jobs older than 30 days |

Run any of them by hand (as root, then chown):
```bash
php artisan simplesign:reminders
php artisan schedule:list            # confirm the schedule
chown -R nginx:nginx storage bootstrap/cache
```

## Other artisan commands

| Command | Purpose |
|---|---|
| `simplesign:make-admin {email} {--name=} {--password=}` | Creates the user if missing (prints a random 16-char password unless `--password` is given), then sets `is_admin=true`, `status=active` |
| `simplesign:checkpoint 2026-11-20` | Checkpoint a specific day |

Backups: [BACKUP-RECOVERY.md](BACKUP-RECOVERY.md).

# Backups and recovery

What to back up, and how to recover a lost server, database, key or outside service.

---

## What to back up

| Item | Why |
|---|---|
| Database dump (`--routines --triggers --events`) | envelopes, audit trail, hashes, users |
| `storage/app/private/` (vault) | every document, already encrypted with `SS_VAULT_KEY` |
| The seal directory (`SS_SEAL_DIR`) | document-sealing key and certificates |
| `.env` | `APP_KEY`, `SS_VAULT_KEY`, database and API credentials |

**The vault is useless without `SS_VAULT_KEY`, and the database without the vault cannot produce documents. Always back up and restore all of them together.**

- Use an encrypted, off-site repository: the `.env` and the seal key are in it. Run it daily and check it regularly.
- Heartbeat: have the backup job touch `storage/app/last-backup` when it succeeds; Admin → System health turns red after 30 h.
- Test a restore every month: load the dump into a scratch database, decrypt a completed envelope's sealed PDF with the restored key, and compare its SHA-256 with `envelopes.final_sha256`.

## Recovery
1. Prepare the server ([SETUP.md](SETUP.md)).
2. Restore `.env`, the seal directory and the vault, with their owners and modes.
3. Restore the database. The dump's triggers have a `DEFINER`; if that user does not exist on the new server, strip it first: ``sed -E 's/DEFINER=`[^`]+`@`[^`]+`//g'``.
4. Install the code ([DEPLOYMENT.md](DEPLOYMENT.md)), then the web server, worker and cron.
5. Check: `php artisan simplesign:verify-chains` (all intact), Admin → System health all green, download a completed PDF and verify it at `/verify/{ID}`.

Anything sent after the last backup is lost from the server, but participants keep the copies they downloaded. The verify page will not know those envelopes.

## Partial failures
- **Seal key lost or compromised:** issue a new seal certificate from the offline CA ([../evidence/SEALING.md](../evidence/SEALING.md)). Old documents stay valid: their timestamp proves they were sealed while the old certificate was valid.
- **TSA down:** finalization retries automatically (`FinalizeEnvelopeJob` backoff + `simplesign:finalize-watchdog`); add another TSA URL to `SS_TSA_URLS`.
- **Mail API down:** emails stay `queued` and retry for about 2 hours, then `failed`; retry from Admin → Email log.
- **Vault key lost:** documents cannot be decrypted; only the backup `.env` has it. Never change `SS_VAULT_KEY` without a re-encryption script.

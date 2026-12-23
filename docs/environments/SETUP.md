# Production setup

The one-time steps to run TayonSign on your own server: packages, database, `.env`, seal keys, nginx, worker and cron.

---

## Server requirements

| Requirement | Install / check |
|---|---|
| PHP 8.3 + php-fpm with `sodium`, `gd`, `mbstring`, `xml`, `zip`, `pdo_mysql` (`imagick`, `intl` optional) | `php -m` |
| nginx, Supervisor (or systemd), MariaDB or MySQL | — |
| `qpdf`, `poppler-utils` (`pdfinfo`) | your package manager (paths `SS_QPDF`, `SS_PDFINFO`) |
| pyHanko venv for PAdES sealing | `python3 -m venv /opt/simplesign/pyhanko && /opt/simplesign/pyhanko/bin/pip install "pyhanko[opentype,image-support]" pyhanko-cli` |
| A time service such as chrony | server time is part of the audit evidence (the TSA time is the independent one) |
| SELinux, if enforcing | `storage/` and `bootstrap/cache` need `httpd_sys_rw_content_t` |

### Outbound connections

| Service | Host | Used for | Failure behaviour |
|---|---|---|---|
| RFC 3161 TSA | `timestamp.digicert.com`, fallback `freetsa.org` (`SS_TSA_URLS`) | timestamp inside every PAdES seal | finalization retries; never completes without a seal |
| Rexset mail API | `send.rexset.com` | every email | `SendMailJob` retries, then `failed` in `email_log` |
| Cloudflare Turnstile | `challenges.cloudflare.com` | human check on forms, when keys are set | see [../security/ABUSE-PROTECTION.md](../security/ABUSE-PROTECTION.md) |
| Tayon email validator (optional) | `TAYON_API_URL` | email validation | treated as valid, cached 1 h |
| Tayon CRM (optional) | `TAYON_SIGN_API_URL` | CRM integration | errors shown to the user / push job retries |

## Steps

1. **Database:**
   ```sql
   CREATE DATABASE tayonsign CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   CREATE USER 'tayonsign'@'localhost' IDENTIFIED BY '…';
   GRANT ALL ON tayonsign.* TO 'tayonsign'@'localhost';   -- ALL includes TRIGGER
   ```
   The migration creates append-only triggers on `audit_events` and `audit_checkpoints`. If binary logging is on (`SHOW VARIABLES LIKE 'log_bin'`) and the user lacks SUPER, MariaDB refuses `CREATE TRIGGER` unless `log_bin_trust_function_creators=1`; set it, or run that migration once as an admin user. Check afterwards: `SHOW TRIGGERS` lists `audit_events_no_update`, `audit_events_no_delete`, `audit_checkpoints_no_update`, `audit_checkpoints_no_delete`.
2. **Code:** clone the repository, then `composer install --no-dev --optimize-autoloader`.
3. **`.env`:** copy `.env.example`, then `chown root:nginx .env && chmod 640 .env`. Set at least `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL`, `APP_KEY` (`php artisan key:generate`), `SS_VAULT_KEY` (`openssl rand -base64 32`), `DB_*`, `SESSION_SECURE_COOKIE=true`, `REXSET_EMAIL_API_KEY`, `MAIL_FROM_ADDRESS`, `MAIL_FROM_NAME`, `TURNSTILE_SITE_KEY`, `TURNSTILE_SECRET_KEY`, and `SS_SEAL_ENABLED=true` once the keys below exist. Choose your own `SS_*_RCPT_*` limits: the defaults are public. All variables: [CONFIGURATION.md](CONFIGURATION.md).
4. **Seal keys:** `SEAL_ORG="Your Company" SEAL_CONTACT="sign@example.com" ops/seal/init-ca.sh /etc/simplesign "Your Company"`. Then **move `ca-key.pem` off the server**. Details: [../evidence/SEALING.md](../evidence/SEALING.md).
5. **Migrate and cache:** `php artisan migrate --force`, then `config:cache`, `route:cache`, `view:cache`, then `chown -R nginx:nginx storage bootstrap/cache`.
6. **nginx:** root is the `public/` folder, nothing else.
   ```nginx
   server {
       listen 443 ssl;
       server_name sign.example.com;
       root /srv/tayonsign/public;
       index index.php;
       client_max_body_size 30m;                      # the app limit is 25 MB per PDF

       location / { try_files $uri $uri/ /index.php?$query_string; }
       location ~ \.php$ {
           include fastcgi_params;
           fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
           fastcgi_pass unix:/run/php-fpm/www.sock;
       }
       location ~ /\.(?!well-known) { deny all; }
   }
   ```
   Allow the same size in PHP (`upload_max_filesize`, `post_max_size`).
7. **Queue worker and scheduler:** [SCHEDULER-QUEUE.md](SCHEDULER-QUEUE.md).
8. **Admin user:** `php artisan simplesign:make-admin you@example.com` (creates the account and prints a random password if it does not exist).
9. **Backups:** [BACKUP-RECOVERY.md](BACKUP-RECOVERY.md).
10. **Check:** Admin → System health all green; send a test document to yourself, sign it, and open `/verify/{ID}`.

The visitor's IP address is part of the evidence and of the rate limits, so forwarded headers are believed only from Cloudflare's ranges by default (`config/trustedproxy.php`). Behind another proxy or load balancer, set `TRUSTED_PROXIES` to its addresses; otherwise every visitor appears with the proxy's IP. Never use `*` on a server that can be reached directly.

## Development server
With `APP_ENV=local`, `APP_INDEXABLE` defaults to false, so every page is `noindex`. Keep a separate `SS_VAULT_KEY`, database and seal directory (for example `/etc/simplesign/dev`). For a quick local run, see the [README](../../README.md#quick-start).

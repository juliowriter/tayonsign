# Deployment

A safe order of steps to update a running TayonSign, and the pitfalls. Read before every update.

---

## Never overwrite
The server's `.env`, the vault (`storage/app/private`) and the seal keys (`SS_SEAL_DIR`). If you sync files instead of using git, exclude them, along with `storage/logs`, `storage/framework`, `storage/app/livewire-tmp` and `bootstrap/cache/*.php`.

## Steps

| # | Step |
|---|---|
| 1 | Run `php artisan test` on the version you are about to deploy |
| 2 | Take a database backup when there are new migrations |
| 3 | Update the code |
| 4 | `composer install --no-dev --optimize-autoloader` |
| 5 | `php artisan migrate --force` |
| 6 | `optimize:clear`, then `config:cache`, `route:cache`, `view:cache` |
| 7 | `php artisan queue:restart` (writes a cache file, so run it before the chown) |
| 8 | `chown -R nginx:nginx storage bootstrap/cache`; with SELinux, `chcon -R -t httpd_sys_rw_content_t storage bootstrap/cache` |
| 9 | Restart php-fpm (restart, not reload, so OPcache drops old code) and the queue worker |
| 10 | Check that `/`, `/login`, `/verify`, `/sitemap.xml` and `/trust/simplesign-ca.pem` answer 200, and that Admin → System health is green |

After changing only `.env`: `php artisan config:cache`, steps 8 and 9.

## Pitfalls

| Problem | Cause | Fix |
|---|---|---|
| 500 errors / "permission denied" after running artisan by hand | artisan as root writes root-owned files in `storage/` or `bootstrap/cache` | `chown -R nginx:nginx storage bootstrap/cache` |
| Old code still running | php-fpm reload keeps OPcache; the worker keeps the old code in memory | restart php-fpm and the queue worker |
| Writes blocked although the owner is right | SELinux enforcing | step 8 |
| composer refuses to run | composer as root | `COMPOSER_ALLOW_SUPERUSER=1` |
| Migration creating triggers fails | DB user lacks `TRIGGER`, or binary log restrictions | [SETUP.md](SETUP.md) step 1 |

# Deploy guide

## Server
- Ubuntu 22.04/24.04 VPS (2 vCPU / 4 GB minimum; scale up for traffic)
- PHP 8.2+ with: bcmath, ctype, curl, gd (webp), intl, mbstring, openssl, pdo_mysql, redis, xml, zip
- MySQL 8 · Redis 6+ · Node 20 (build + SSR) · Nginx · Supervisor · Certbot
- Optional: Meilisearch (`KUYOTO_SEARCH=meilisearch`), S3-compatible storage + CDN (`MEDIA_DISK=s3`)

## First deploy
```bash
git clone <your private repo> /var/www/kuyoto && cd /var/www/kuyoto   # or unzip the release
cp .env.example .env && nano .env      # APP_ENV=production, APP_DEBUG=false, APP_URL, DB_*, REDIS_*, ADMIN_PATH, mail, gateway keys
                                       # CACHE_STORE / SESSION_DRIVER: redis (best) or file — never database on a busy site
composer install --no-dev --optimize-autoloader
npm ci && npm run build
php artisan key:generate
php artisan migrate --force --seed
php artisan storage:link
php artisan kuyoto:make-superadmin --name="Owner"
php artisan config:cache && php artisan route:cache && php artisan view:cache && php artisan event:cache
chown -R www-data:www-data storage bootstrap/cache
```

**Live keys live only in the server `.env`. Never commit `.env`. `APP_DEBUG=false` in production.**

## Nginx (core)
```nginx
server {
  server_name kuyoto.in www.kuyoto.in;
  root /var/www/kuyoto/public;
  index index.php;
  client_max_body_size 20M;
  add_header X-Frame-Options SAMEORIGIN; add_header X-Content-Type-Options nosniff; add_header Referrer-Policy strict-origin-when-cross-origin;
  location / { try_files $uri $uri/ /index.php?$query_string; }
  location ~ \.php$ { include snippets/fastcgi-php.conf; fastcgi_pass unix:/run/php/php8.3-fpm.sock; }
  location ~* \.(css|js|svg|png|jpg|webp|woff2)$ { expires 30d; access_log off; }
}
# Realtime (Reverb) on its own sub-domain. NEVER proxy /app/ on the main domain — /app is the brand dashboard.
server {
  server_name ws.kuyoto.in;
  location / { proxy_pass http://127.0.0.1:8080; proxy_http_version 1.1; proxy_set_header Host $host; proxy_set_header Upgrade $http_upgrade; proxy_set_header Connection "Upgrade"; }
}
# .env: REVERB_HOST=ws.kuyoto.in  REVERB_PORT=443  REVERB_SCHEME=https  BROADCAST_CONNECTION=reverb
# Without Reverb everything still works: chat + notifications fall back to cheap polling.
```
Then `certbot --nginx -d kuyoto.in -d www.kuyoto.in`.

PHP-FPM: `pm = dynamic`, `pm.max_children` ≈ RAM(MB)/60. OPcache: `opcache.enable=1`, `opcache.memory_consumption=256`, `opcache.validate_timestamps=0` (reload FPM on deploy).

## Cron (one line)
```
* * * * * cd /var/www/kuyoto && php artisan schedule:run >> /dev/null 2>&1
```
This runs: booking expiry (15 min), auto-approve (hourly), subscription expiry, ad impressions flush, housekeeping, saved-search alerts, sitemap warmup, trust recompute.

## Supervisor
```ini
[program:kuyoto-horizon]
command=php /var/www/kuyoto/artisan horizon
autostart=true
autorestart=true
user=www-data
stopwaitsecs=3600

[program:kuyoto-ssr]
command=php /var/www/kuyoto/artisan inertia:start-ssr
autostart=true
autorestart=true
user=www-data

[program:kuyoto-reverb]
command=php /var/www/kuyoto/artisan reverb:start --host=127.0.0.1 --port=8080
autostart=true
autorestart=true
user=www-data
```

## Payments
1. Keep `payments.gateway = fake` until KYC with Razorpay/Cashfree is done.
2. Put **test** keys in `.env` → switch gateway in Superadmin → Settings → Payments → test end-to-end.
3. Webhook URLs: `https://kuyoto.in/webhooks/razorpay` and `/webhooks/cashfree`, with the secret from `.env`.
4. Only then swap to live keys on the server.

## Backups
- DB: nightly `mysqldump --single-transaction kuyoto | gzip | gpg -c > backup.sql.gz.gpg` → off-server storage (S3/B2). Keep 14 daily + 8 weekly.
- `storage/app` (private KYC docs) → encrypted sync.
- **Test a restore once a month.**

## Every deploy
```bash
php artisan down --render="errors::503"
git pull   # or unzip new release over, keeping .env and storage/
composer install --no-dev -o && npm ci && npm run build
php artisan migrate --force
php artisan optimize && php artisan horizon:terminate
sudo systemctl reload php8.3-fpm && supervisorctl restart kuyoto-ssr kuyoto-reverb
php artisan up
```

## Rollback
Keep the previous release folder (`/var/www/releases/<date>`) and symlink `current`. To roll back, point the symlink to the old release, then reload FPM and restart Supervisor. Migrations are additive; only run `migrate:rollback --step=N` if you know exactly which ones.

## Post-deploy checklist
- [ ] `/` loads, the face wall moves, Hindi toggle works
- [ ] `/admin` and `/wp-admin` give 404; `/<ADMIN_PATH>/login` works and asks for 2FA
- [ ] View-source on public pages has no admin route or name
- [ ] Register creator + brand → fake booking end-to-end
- [ ] Emails arrive (check SPF/DKIM)
- [ ] `robots.txt`, `sitemap.xml`, `llms.txt` are correct
- [ ] Horizon dashboard (`/<ADMIN_PATH>/horizon`, superadmin only) is green and the cron runs (`schedule:list`)

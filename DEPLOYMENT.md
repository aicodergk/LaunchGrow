# LaunchGrow — Production Deployment & Operations Guide

## 1. Frontend Production Build

Production builds (`import.meta.env.PROD === true`) automatically **disable** the development mock adapter and strictly use `HttpApiAdapter` against your PHP 8.4+ REST API.

1. Create `frontend/.env.production`:
   ```env
   VITE_API_MODE=api
   VITE_API_BASE_URL=https://api.yourdomain.com/api/v1
   ```
   *(If deploying the API under the same domain at `/api`, use `https://yourdomain.com/api/api/v1` or set `APP_BASE_PATH=/api` on the backend and use `https://yourdomain.com/api/v1`.)*

2. Build static assets:
   ```bash
   cd frontend
   npm ci
   npx tsc --noEmit
   npm run build
   ```

3. Output is written to `frontend/dist/` (including `frontend/public/.htaccess` copied automatically for React Router SPA fallback on Apache/LiteSpeed).

---

## 2. Database Setup (MySQL / MariaDB on cPanel)

1. In cPanel → **MySQL® Databases**, create:
   - A database (e.g. `cpaneluser_launchgrow`)
   - A database user with a strong password
   - Grant **ALL PRIVILEGES** on that database to the user.
2. Import the consolidated schema via **phpMyAdmin** or SSH:
   ```bash
   mysql -u cpaneluser_user -p cpaneluser_launchgrow < backend/database/install.sql
   ```
3. Import the consolidated seed data (roles, permissions, categories, plans, tags, badges, settings):
   ```bash
   mysql -u cpaneluser_user -p cpaneluser_launchgrow < backend/database/seed.sql
   ```
4. Promote your initial Platform Super Admin account (after registering via the UI or API):
   ```sql
   UPDATE users SET is_super_admin = 1 WHERE email = 'admin@yourdomain.com' LIMIT 1;
   ```

---

## 3. PHP 8.4+ Backend Deployment on cPanel

### Recommended layout (Subdomain)
1. In cPanel → **Domains**, create `api.yourdomain.com` pointing its document root to:
   `/home/<cpaneluser>/launchgrow-backend/public`
2. Upload `/backend` to `/home/<cpaneluser>/launchgrow-backend` (outside `public_html` so `.env`, `config/`, `src/`, `database/`, and `storage/` are never web-accessible).
3. Select **PHP 8.4** in cPanel → **MultiPHP Manager** and ensure `pdo_mysql`, `json`, `curl`, and `mbstring` extensions are enabled.
4. Install Composer dependencies:
   ```bash
   cd ~/launchgrow-backend
   composer install --no-dev --optimize-autoloader
   ```
5. Create `~/launchgrow-backend/.env` from `backend/.env.example`:
   ```env
   APP_NAME=LaunchGrow
   APP_ENV=production
   APP_DEBUG=false
   APP_URL=https://api.yourdomain.com
   APP_BASE_PATH=
   FRONTEND_ORIGIN=https://yourdomain.com

   DB_HOST=localhost
   DB_PORT=3306
   DB_DATABASE=cpaneluser_launchgrow
   DB_USERNAME=cpaneluser_user
   DB_PASSWORD=STRONG_PASSWORD_HERE

   SESSION_NAME=launchgrow_session
   SESSION_LIFETIME=7200
   SESSION_SECURE=true
   SESSION_SAMESITE=Lax
   SESSION_DOMAIN=.yourdomain.com

   AUTH_MAX_LOGIN_ATTEMPTS=5
   AUTH_LOCKOUT_MINUTES=15

   RAZORPAY_KEY_ID=rzp_live_xxxxxxxx
   RAZORPAY_KEY_SECRET=xxxxxxxx
   RAZORPAY_WEBHOOK_SECRET=xxxxxxxx
   RAZORPAY_CURRENCY=INR
   ```
   Set file permissions:
   ```bash
   chmod 600 ~/launchgrow-backend/.env
   chmod 750 ~/launchgrow-backend/storage/logs
   ```

### Upload Frontend
Upload the contents of `frontend/dist/` to `public_html/` (ensure `.htaccess` is included — enable "Show Hidden Files" in cPanel File Manager).

### Force HTTPS
Enable AutoSSL / Let's Encrypt in cPanel for both `yourdomain.com` and `api.yourdomain.com`. `SESSION_SECURE=true` requires HTTPS for session cookies to be transmitted.

---

## 4. Razorpay Webhook Setup

In the Razorpay Dashboard → **Webhooks**:
- **URL:** `https://api.yourdomain.com/api/v1/webhooks/razorpay`
- **Secret:** Must match `RAZORPAY_WEBHOOK_SECRET` in `backend/.env`
- **Events:** `payment.captured`, `payment.failed`, `subscription.charged`, `refund.processed`

---

## 5. Health Check Verification

After deploying, verify both PHP and MySQL connectivity:
```bash
curl -i https://api.yourdomain.com/api/v1/health
```
Expected response: HTTP `200` with `"status": "ok"` and `"database": { "status": "ok" }`. If MySQL is unreachable, it returns HTTP `503` without exposing credentials.

---

## 6. Backup & Recovery

### Automated MySQL Backup (cPanel Cron Job)
Schedule a daily cron job in cPanel → **Cron Jobs**:
```bash
mysqldump --single-transaction --routines --triggers -u cpaneluser_user -p'STRONG_PASSWORD' cpaneluser_launchgrow | gzip > /home/<cpaneluser>/backups/launchgrow_$(date +\%Y\%m\%d).sql.gz
```
Prune backups older than 14 days:
```bash
find /home/<cpaneluser>/backups -name "launchgrow_*.sql.gz" -mtime +14 -delete
```

### Recovery Procedure
1. Put the frontend in maintenance mode or pause writes if needed.
2. Restore the database snapshot:
   ```bash
   gunzip -c /home/<cpaneluser>/backups/launchgrow_YYYYMMDD.sql.gz | mysql -u cpaneluser_user -p cpaneluser_launchgrow
   ```
3. Verify `GET /api/v1/health` returns `200 OK` and check `storage/logs/app.log` for any errors.

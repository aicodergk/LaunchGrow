# LaunchGrow

**Launch. Get Seen. Grow.**

LaunchGrow is a multi-tenant SaaS launchpad and community platform built with a decoupled architecture designed for cPanel shared hosting (Apache/LiteSpeed + PHP 8.4+ + MySQL).

## Architecture

- **`/frontend`** — React 19, TypeScript, Vite, Tailwind CSS, shadcn/ui patterns, Lucide React, React Router.
- **`/backend`** — PHP 8.4+, Slim Framework 4, PHP PDO (MySQL-compatible), Composer.

The frontend communicates exclusively with the PHP REST API (`/api/v1/*`) over HTTP/JSON. For local UI previews without a running PHP/MySQL server, the frontend includes a switchable development mock adapter (`VITE_API_MODE=mock`).

> **Note:** No Firebase, Firestore, Supabase, PostgreSQL, or Node.js production backend is used.

## Local Development

### Frontend
```bash
cd frontend
cp .env.example .env
npm install
npm run dev
```

Set `VITE_API_MODE=mock` in `frontend/.env` to preview with the development mock adapter, or `VITE_API_MODE=api` with `VITE_API_BASE_URL` pointing to your local/staging PHP backend.

### Backend
```bash
cd backend
cp .env.example .env
composer install
```

Import the SQL migrations in `backend/database/migrations/` into your MySQL database in numerical order.

To run locally with PHP's built-in server:
```bash
php -S localhost:8080 -t public
```

## cPanel Shared Hosting Deployment

1. **Frontend:** Run `npm run build` in `/frontend` and upload the contents of `frontend/dist/` to `public_html/` (with an SPA `.htaccess` fallback to `index.html`).
2. **Backend:** Upload `/backend` to `public_html/api/` (or a subdomain like `api.yourdomain.com`). Point the document root to `backend/public/` if using a subdomain, or keep `backend/.htaccess` in place so requests route to `public/index.php`.
3. **Database:** Create a MySQL database and user in cPanel, run `backend/database/migrations/*.sql` via phpMyAdmin or CLI, and set credentials in `backend/.env` (never expose `.env` publicly).
4. **Environment:** Set `VITE_API_MODE=api` and `VITE_API_BASE_URL=https://api.yourdomain.com/api/v1` before building the frontend.

## Application Modules

1. Public homepage
2. Product discovery
3. Product categories
4. Launchpad
5. Daily, weekly, monthly, and yearly rankings
6. Product details
7. Product comparison
8. Alternatives directory
9. Deals and marketplace
10. Community feed
11. Maker profiles
12. User dashboard
13. Organization workspace
14. Subscription and billing
15. Super Admin dashboard
16. Authentication pages
# LaunchGrow
# LaunchGrow

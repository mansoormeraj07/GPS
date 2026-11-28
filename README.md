# TrackPro GPS (Heptix GPS)

Multi-company GPS fleet tracking platform built with Laravel 13, MySQL, Blade + Tailwind and Leaflet.
Live site: https://gps.heptix.ae

## How updates reach the live site

```
change code → commit to main on GitHub → server cron (every 5 min) → tests → live
```

- The server runs `~/trackpro-kit/deploy.sh` every 5 minutes (cPanel cron job).
- It checks the newest commit on `main`. If it is new, it downloads it, runs **all tests** on a
  separate in-memory database and only if every test passes copies the code to the live app,
  runs migrations and clears caches.
- If a test fails, the live site is not changed. Log: `~/trackpro-kit/deploy.log`.
- The script never touches `.env`, `storage/` or `vendor/`.

**Because `public/build` is deployed as-is, run `npm run build` and commit `public/build`
whenever CSS or JS in `resources/` changes** (the server has no Node.js).

## Folders

| Path | What |
| --- | --- |
| `app/` | Laravel code (tenancy, GPS ingest, reports, alerts, billing, branding) |
| `resources/views` | Blade pages (admin = Super Admin, client = company users) |
| `database/migrations` | Database tables |
| `tests/` | Feature and unit tests (`php artisan test`) |
| `deploy/deploy.sh` | The server's auto-deploy script (copies itself to the server on every deploy) |
| `gps-gateway/` | Optional Traccar gateway for hardware trackers (TCP/UDP, runs on a VPS) |
| `docs/` | Database schema, progress log, feature notes |

## Local development

```bash
composer install
cp .env.example .env && php artisan key:generate
php artisan migrate --seed      # demo data
npm install && npm run dev
php artisan test
```

## Rules

- Each company sees only its own data (`TenantContext`, `CompanyScope`); tests in
  `tests/Feature/TenantIsolationTest.php` must keep passing.
- Simulated GPS data is always labelled as simulated, never as real GPS data.
- No secrets in this repository (it is public): `.env` stays on the server only.

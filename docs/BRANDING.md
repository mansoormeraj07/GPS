# TrackPro GPS – Branding (update 2)

## What it does
- **Super Admin → System → Branding**: portal name, login headline, main colour, logo, favicon,
  support email and phone. Used on every page, the login page, the browser tab, emails and
  PDF / Excel reports.
- **Company Admin → Company → Company Logo**: the company's own logo. Only users of that
  company see it (menu + PDF reports). The menu then shows "Powered by <portal name>".

## Security
- Images: PNG, JPG, WEBP only (checked from the file content), max 1 MB (favicon: PNG, 256 KB).
  SVG is refused because it can contain JavaScript.
- Files are stored privately in `storage/app/private/branding/` with random names and sent by
  Laravel with `nosniff` and a strict Content-Security-Policy header.
- `/app/branding/logo` has no company ID in it: it always sends the logo of the logged-in
  user's own company, so one company can never load another company's logo.
- The colour must be `#rrggbb`; only generated colour codes are written into the page.
- Changes are written to the audit log (`branding.updated`, `company.logo_updated`).

## Files
New: `app/Branding/Branding.php`, `app/Models/Setting.php`, `app/View/BrandingComposer.php`,
`app/Http/Controllers/BrandingAssetController.php`, `app/Http/Controllers/Admin/BrandingController.php`,
`app/Http/Controllers/Client/BrandingController.php`, `app/Http/Requests/BrandingRequest.php`,
`app/Http/Requests/CompanyBrandingRequest.php`, `resources/views/admin/branding/edit.blade.php`,
`resources/views/client/branding/edit.blade.php`, `resources/views/partials/brand-head.blade.php`,
`database/migrations/2026_10_31_000009_create_settings_table_and_company_logo.php`,
`tests/Feature/BrandingTest.php`.

Changed (small edits): `routes/web.php` (5 routes), `config/trackpro.php` (2 menu items),
`app/Providers/AppServiceProvider.php` (register Branding), `resources/views/layouts/app.blade.php`,
`resources/views/auth/login.blade.php`, `resources/views/partials/sidebar.blade.php` (name/logo instead
of fixed "TrackPro GPS"), `resources/views/reports/pdf.blade.php`, `app/Reports/ReportExporter.php`,
`app/Reports/ReportQuery.php` (logo in PDF, name in Excel), `app/Notifications/SubscriptionExpiringNotification.php`
(name in emails), `app/Http/Controllers/Auth/LoginController.php`, `app/Http/Middleware/EnsureCompanyUser.php`,
`resources/views/client/subscription/show.blade.php`, `resources/views/client/vehicles/show.blade.php`
("TrackPro" → portal name in client messages), `resources/js/icons.js` (6 icons), `public/build` (rebuilt CSS/JS).

## Database
- New table `settings` (key, value). Keys used: `brand.name`, `brand.tagline`, `brand.color`,
  `brand.logo`, `brand.favicon`, `brand.support_email`, `brand.support_phone`.
- New column `companies.logo_path` (nullable).

## Test
`php artisan test --filter=BrandingTest` (9 tests).

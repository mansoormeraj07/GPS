# TrackPro GPS – Progress log

The full architecture, database schema (v0.2) and development plan are kept in the
"TrackPro GPS – Technical Architecture & Development Plan" document (tabs: plan, Phase 1 – System Architecture).
This file is the short copy kept inside the project.

| Date | Phase | What happened |
|---|---|---|
| 2026-10-31 | Update 2 – Branding | Super Admin Branding page (portal name, login headline, main colour with automatic shades, logo, favicon, support email/phone) used on all pages, login, browser tab, emails and PDF/Excel reports; Company Admins can upload their company's own logo (shown only to that company, "Powered by" line). New `settings` table and `companies.logo_path`. PNG/JPG/WEBP only, private storage, random names. 9 new tests. Pages rendered in Chromium: no PHP warnings or JS errors. |
| 2026-10-30 | Phase 6 – full re-check | Automatic cross-reference of all 176 PHP files and 49 views (classes, route→controller methods, views, model/factory columns vs migrations, config keys, policies, enum cases; checker proven on 5 planted errors): 0 problems. 17 logic tests run (all pass). 43 pages from Phases 2–6 rendered and opened in Chromium: no PHP warnings, no JavaScript errors. Fixed 3 date calculations (time zones west of UTC, daylight-saving rounding). Laravel itself still cannot be installed in the build environment (Packagist blocked). |
| 2026-10-30 | Phase 6 – Business modules | Subscription plans and subscriptions (Super Admin: plans, give/change/renew/cancel; limits copied to the company; expiry warnings 14/7/1 days by alert + email; past due → suspended after 14 days); geofences (circle/polygon editor, entry/exit alerts checked on every newest point); offline/back-online alerts every 5 min; notification bell; 6 reports (daily, monthly, distance, overspeed, idle, trips) filterable by vehicle and date, with daily summary cache, Excel (own .xlsx writer) and PDF (dompdf, printable fallback) export; simulated data labelled in alerts, reports and exports. Pure logic run here (8 unit tests pass, Excel verified with openpyxl); 13 pages checked in a browser. 41 new tests (151 total), Laravel tests not yet run on the owner's computer. Scope moved forward: geofences/alerts (was 7), reports (was 8), subscriptions (was 9). |
| 2026-10-30 | Phase 5 – Live tracking | Live map (Leaflet/OSM, polling every 10 s, search, status filter, popups, plate labels) for company users and Super Admin (company filter); vehicle_latest_positions; Moving/Idle/Offline rules; trip detection (run here against 16 scenarios, all pass); trip history and route playback pages; simulator with drive/park cycles and history backfill; simulated data always labelled; gps-gateway (Traccar on VPS) as separate ingestion service. 19 new tests (111 total), Laravel tests not yet run on the owner's computer. |
| 2026-10-30 | Phase 4 – Devices, vehicles, drivers | Device models catalogue, SIM cards, GPS device registration (IMEI, model, protocol, SIM, one-time token), lend/install/return with history, vehicles and drivers web pages and API, driver assignment with history, connection status, device integration architecture (protocol registry, 3 decoders, ingest endpoints, PositionIngestor), demo simulator command. Ingest endpoint moved forward from Phase 5. 37 new tests (92 total), not yet run on the owner's computer. |
| 2026-10-30 | Phase 3 – Backend & database | MySQL migrations (9 tables), login/logout with sessions, Super Admin and company roles, company registration and management, company user management, automatic company filter (BelongsToCompany + CompanyScope, fail-closed), REST API v1 with Sanctum tokens, audit log, 54 automated tests incl. 19 isolation tests. Built without being able to run Laravel in the build environment – first run of `php artisan test` happens on the owner's computer. |
| 2026-10-30 | Phase 2 – Dashboard design | Laravel 13 project files: Super Admin and Client dashboards, collapsible navy sidebar, KPI cards, Chart.js charts, Leaflet live map, sample data only. No login, no database tables yet. |
| 2026-10-30 | Phase 1 – Architecture | 24-table schema v0.2, roles, company isolation, device management, location storage, billing, APIs. Awaiting approval of 9 decisions. |
| 2026-10-30 | Planning | Architecture and plan; hosting-check.php prepared (results still needed). |

## Phase status

| Phase | Content | Status |
|---|---|---|
| 0 | Hosting check, computer setup | Hosting check pending |
| 1 | System architecture | Written, awaiting approval |
| 2 | Dashboard design with sample data | Delivered |
| 3 | Login, companies, users, roles, company isolation, audit log, REST API | Delivered – tests to be run |
| 4 | Devices, SIM cards, vehicles, drivers, assignments, ingest architecture, simulator | Delivered – tests to be run |
| 5 | Live tracking, trip history, route playback, GPS gateway service | Delivered – tests to be run |
| 6 | Reports + Excel/PDF, geofences, alerts, offline notifications, plans and subscriptions | **Delivered – please run the tests** |
| 7 | Real dashboard numbers (replace sample data), company settings, audit log page | Proposed next |
| 8 | Invoices and payments | |
| 9 | Backups, go-live on cPanel (cron job, mail) | |
| 10 | Real GPS device integration | Needs device brand and model |

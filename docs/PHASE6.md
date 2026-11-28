# TrackPro GPS – Phase 6: Reports, geofences, alerts and subscriptions

## What this phase adds

| Requirement | Where / how |
|---|---|
| Daily and monthly vehicle reports | **Reports** page → *Daily vehicle report* (one row per vehicle per day) and *Monthly vehicle report* (one row per vehicle per month, up to 12 months) |
| Distance, overspeed, idle, trip reports | Same page: *Distance*, *Overspeed* (above the vehicle's speed limit), *Idle* (engine on and standing still ≥ 5 min), *Trip* reports |
| Filter every report by date and vehicle | Vehicle (one or all) + From/To dates, quick buttons *Today / Yesterday / Last 7 / Last 30 days*. Dates use the company's time zone |
| PDF and Excel export | **Excel** and **PDF** buttons above every report. Excel is a real `.xlsx` file (numbers stay numbers). PDF needs one package (Step 2) |
| Geofence entry and exit alerts | **Geofences** page: draw circles or polygons on the map. Every new GPS position is checked; entering/leaving creates an alert |
| Vehicle offline notifications | Checked every 5 minutes: no GPS data for 30 minutes → one "offline" alert; one "back online" alert when data returns |
| Client subscription plans | **Plans** page (Super Admin): price list with vehicle limit, user limit, report history, monthly/yearly price |
| Vehicle limits per subscription | Giving a company a plan copies its limits to the company. Adding a vehicle above the limit is refused (already enforced since Phase 4) |
| Subscription expiry alerts | Checked daily: in-app alert **and email** 14, 7 and 1 day(s) before the end. After the end: company *Past due* (still has access). 14 days later: *Suspended* |
| Super Admin manages plans, clients, subscriptions | **Subscriptions** page: every company, plan, end date, usage; per company: give/change plan, renew, change dates/limits/price, cancel |
| Clients only access their own records | Geofences, alerts, reports and subscriptions are all filtered by company on the server, like vehicles. Another company's id answers **404** |
| Notification bell | The bell in the top bar is now real: unread alerts (checked every minute). For the Super Admin: subscriptions ending soon |

**Simulated data stays labelled:** an alert caused by a demo position is marked **Simulated**; reports have a *Data* column
(*Live GPS / Simulated / Partly simulated*) and a yellow notice — also in the Excel file and the PDF — whenever simulated data is included.

> **What has been checked:** the geometry (circle/polygon), the report calculations and the Excel writer were **run** here
> (8 unit tests pass; the Excel file was opened with a separate spreadsheet library to confirm it is valid).
> All 13 new pages were rendered and opened in a real browser: drawing circles and polygons, the bell, report filters and
> the printable PDF page work with no errors. As before, **the Laravel tests have not been run yet** (Step 4 – please send me
> the output if anything fails).

### Update after the full re-check (version 2 of this package)
Before deployment, every file was checked again. Three date calculations were corrected:

| File | Fix |
|---|---|
| `app/Billing/SubscriptionService.php` | "Is the subscription still valid today?" now compares plain dates. Before, for companies in time zones **west** of UTC (e.g. America) a subscription ending today counted as already ended |
| `app/Models/Subscription.php` | "Days left" is rounded, so it is never one day short in countries that change their clocks |
| `app/Reports/ReportQuery.php` | The 31-day limit uses the same rounding |

If you already copied the first Phase 6 package: copy these three files again (or the whole package – nothing else changed in a way you need to redo).

---

## Install

**Before you start:** Phase 5 must be installed.

### Step 1 – Copy the files
Copy everything inside `trackpro-phase6` into `Herd/trackpro` and choose **Replace**.

Existing files that change (nothing that works today is removed):

| File | Change |
|---|---|
| `app/Gps/PositionIngestor.php` | After storing a vehicle's **newest** point, it asks the new GeofenceMonitor whether the vehicle entered or left a geofence |
| `app/Gps/DeviceSimulator.php` | Demo vehicles now idle 6 minutes (was 2) before switching off, so the Idle report has data |
| `app/Models/Company.php` | New `subscriptions`, `activeSubscriptions`, `currentSubscription` relations |
| `app/Providers/AppServiceProvider.php` | Registers the bell/notice data (`app/View/TopbarComposer.php`) and the geofence monitor |
| `config/trackpro.php` | `current_phase` = 6; new `alerts` and `reports` settings; menu: Subscriptions, Plans, Geofences, Alerts, Reports, Subscription |
| `routes/web.php`, `routes/api.php` | New pages and API addresses |
| `routes/console.php` | Three new scheduled tasks (see Step 5) and alert clean-up after 180 days |
| `database/seeders/DatabaseSeeder.php` | Demo plans, subscriptions and geofences; runs the offline and subscription checks |
| `resources/views/partials/topbar.blade.php` | Real notification bell |
| `resources/views/layouts/app.blade.php`, `partials/flash.blade.php` | Subscription notice bar; yellow/red flash messages |
| `resources/views/admin/companies/*` | "Subscription" button; note that limits come from the plan |
| `resources/views/partials/sample-banner.blade.php`, `client/dashboard.blade.php` | Updated text; link to the real Alerts page |
| `resources/js/app.js`, `resources/js/icons.js`, `public/build/` | Bell and geofence map scripts, new icons |

New: 2 migrations, `app/Alerts/*`, `app/Billing/*`, `app/Reports/*`, `app/Notifications/*`, `app/View/*`, `app/Tracking/Geo.php`,
5 models, 2 enums, 3 commands, controllers, requests, policies, resources, pages and 6 test files.

### Step 2 – Install the PDF package (once)
```bash
composer require barryvdh/laravel-dompdf
```
This adds the library that turns a page into a PDF file. Without it, the **PDF** button opens a printable page instead
(use the browser's *Print → Save as PDF*). Excel needs nothing extra.

### Step 3 – Update the database
```bash
php artisan migrate:fresh --seed
```
This recreates all demo data, now including plans, subscriptions, geofences and some **simulated** alerts. It takes up to a minute.
*(Only on your own computer! On a live server you would run `php artisan migrate` instead, which keeps existing data.)*

### Step 4 – Run the tests
```bash
php artisan test
```
Expected: **151 passed** (110 from earlier phases + 41 new). *(The Phase 5 README said 111; the correct number was 110.)*
Only the new ones: `php artisan test --filter="SubscriptionTest|GeofenceAlertTest|ReportTest|GeoTest|DayAnalyzerTest|XlsxWriterTest"`

### Step 5 – Run the scheduler (offline alerts, expiry checks, report summaries)
Phase 6 adds three scheduled tasks:

| Task | When | What |
|---|---|---|
| `trackpro:check-offline` | every 5 minutes | Offline / back-online alerts |
| `trackpro:check-subscriptions` | daily 06:00 | Expiry warnings (14/7/1 days), expire, suspend after 14 days |
| `trackpro:summarize-days` | daily 01:30 | Pre-calculates daily totals so reports open fast |

On your computer, open a **second terminal** and run:
```bash
php artisan schedule:work
```
This runs every scheduled task (including the demo simulator) at the right time. Keep it open while testing.
On cPanel this will be one cron job (Phase 9). You can also run any task by hand, e.g. `php artisan trackpro:check-offline`.

### Step 6 – Email (optional)
Expiry warnings are emailed to the company admins and the company's contact email. Laravel's default `.env` has
`MAIL_MAILER=log`: emails are **written to `storage/logs/laravel.log`** instead of being sent – fine for testing.
For real email, set your mail server in `.env` (`MAIL_MAILER=smtp`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`,
`MAIL_FROM_ADDRESS`). A mail problem never stops the check – it is written to the log.

---

## Test checklist

**As admin@trackpro.test (Super Admin, password TrackPro2026):**
- [ ] **Plans**: four plans (Trial, Starter, Business, Enterprise). Edit one; untick *Available* – it shows "Off".
- [ ] **Subscriptions**: Al Noor on *Business* (yearly), Gulf Star on *Trial* with "6 days left" in red. The bell shows **1**.
- [ ] Open Gulf Star → **Change plan** → *Starter*, monthly → the company becomes *Active*, limits 10 vehicles / 3 users.
- [ ] Gulf Star → **Renew** with an empty date → the end date moves one month further.
- [ ] Al Noor → **Change plan** → *Business*, open *Special limits*, vehicles **3** → a yellow note says they already have 5 vehicles (nothing is deleted; they just cannot add more).
- [ ] Try to delete a plan that a company has had → refused with a message.

**As admin@gulfstar.test:**
- [ ] A blue/yellow bar at the top says the trial ends soon. **Subscription** page shows the plan, usage bars and history.
- [ ] The bell lists the *Subscription ends in 6 days* alert. In `storage/logs/laravel.log` you can see the email.

**As admin@alnoor.test:**
- [ ] **Geofences**: three demo areas on the map. Click the map-pin button next to one to zoom to it.
- [ ] **New geofence** → *Circle*: click the map, move the radius slider, drag the centre. → *Polygon*: click 4 corners, drag one, double-click one to remove it, *Undo*. Save.
- [ ] Try to save a polygon with only 2 corners → the page tells you to add at least 3.
- [ ] With `schedule:work` running, wait a few minutes: **Alerts** fills with *entered / left* alerts, each marked **Simulated**. The bell count goes up.
- [ ] On an alert, click **Replay** → route playback around the moment of the alert.
- [ ] Silent demo vehicles have an *is offline* alert (marked Simulated).
- [ ] **Reports**: choose *Daily vehicle report*, *Today*, all vehicles → table with a yellow "simulated" notice. Try each report type.
- [ ] Choose one vehicle and *Last 7 days*. Then a period of 40 days → error "at most 31 days" (*Monthly* allows 12 months).
- [ ] Click **Excel** → open the file in Excel: a title, the notice line, a frozen header row, numbers you can add up.
- [ ] Click **PDF** → a PDF file downloads (or the printable page, if Step 2 was skipped).
- [ ] As **viewer@alnoor.test**: reports and alerts work, but *New geofence* is not shown.

**Isolation:**
- [ ] As Al Noor, open Geofences, copy a geofence id from an *Edit* link. Log in as Gulf Star and open `/app/geofences/<id>/edit` → **404**.
- [ ] As Gulf Star, put an Al Noor vehicle id into a report address: `/app/reports?type=daily&vehicle=<id>` → **404**.
- [ ] As a company admin, open `/admin/plans` → **403 Forbidden**.

---

## How the pieces work (short)

**Geofence alerts.** `PositionIngestor` stores a point → if it is the vehicle's newest point, `GeofenceMonitor` checks every
active geofence of the vehicle's company (a quick box test first, then the exact circle/polygon test) and compares with the
stored state in `geofence_vehicle_states`. A change → alert. The first point ever seen only records the state (no alert);
late, buffered points never create alerts. Geofences apply to **all vehicles of the company**.

**Offline alerts.** Every 5 minutes, vehicles with a GPS device whose newest point is older than 30 minutes get one alert per outage.
Change the time with `TRACKPRO_OFFLINE_ALERT_MINUTES` in `.env`.

**Reports.** Calculated from the stored GPS points, one day at a time (low memory on shared hosting). Finished days are
saved in `vehicle_day_summaries`, so monthly reports are fast; today is always recalculated. Limits: 31 days (12 months for
Monthly), 5,000 rows, and the plan's *report history* (e.g. Trial: 30 days back). A trip crossing midnight appears as two parts.
Overspeed uses the vehicle's own speed limit (Vehicles → Edit); without one, 80 km/h (`config/trackpro.php` → `reports`).
If a device uploads old data late, recalculate with `php artisan trackpro:summarize-days --days=7`.

**Subscriptions.** A company has one *active* subscription; giving a new plan marks the old one *replaced*. The plan's
limits are **copied** into the subscription, so changing a plan's price later does not change what existing customers bought.

---

## New API endpoints (v1)

| Method and path | Who | What |
|---|---|---|
| `GET /api/v1/reports/{type}?vehicle=&from=&to=&format=json\|xlsx\|pdf` | company users | `type` = daily, monthly, distance, overspeed, idle, trips. JSON has `contains_simulated_data` |
| `GET/POST /api/v1/geofences`, `GET/PUT/DELETE /api/v1/geofences/{id}` | company users | Polygon as `[[lat,lng],…]` |
| `GET /api/v1/alerts?type=&vehicle=&from=&to=&unread=1` | company users | Each alert has `simulated: true/false` |
| `POST /api/v1/alerts/{id}/read`, `POST /api/v1/alerts/read-all` | company users | Mark as read |
| `GET /api/v1/subscription` | company users | Own current subscription |
| `GET /api/v1/admin/plans` | Super Admin | Price list |
| `GET/POST /api/v1/admin/companies/{id}/subscriptions` | Super Admin | History / give a plan |
| `POST /api/v1/admin/subscriptions/{id}/renew` | Super Admin | Renew (optional `ends_on`) |

---

## Common problems

| What you see | Cause | Fix |
|---|---|---|
| No geofence alerts | Simulator not running, or vehicles never cross an area | Run `php artisan schedule:work`; or draw a bigger geofence over the area where markers move |
| No offline alerts | Scheduler not running | `php artisan schedule:work` (or `php artisan trackpro:check-offline` once) |
| PDF button shows a page with "Print / Save as PDF" | PDF package not installed | `composer require barryvdh/laravel-dompdf` |
| `Class "ZipArchive" not found` on Excel export | PHP zip extension missing | Herd has it; on cPanel enable **zip** in *Select PHP Version → Extensions* |
| Report is empty | No GPS data in that period | Choose *Today*, or create history: `php artisan trackpro:simulate --backfill=24` |
| "Your plan keeps N days of history" | The plan's report history limit | Super Admin: give the company a plan with more history days |
| No email in the log | Scheduler not run, or warning already sent for this period | `php artisan trackpro:check-subscriptions`; renewing resets the warnings |
| `Table 'plans' doesn't exist` | Migrations not run | Step 3 |

---

## Phase plan from here (proposal)

Phase 6 covered geofences, alerts, reports and subscriptions, which were planned for Phases 7–9.
Proposed next steps: **Phase 7** – real numbers on both dashboards (replacing the sample data), company settings, audit log page ·
**Phase 8** – invoices and payments · **Phase 9** – backups and go-live on cPanel · **Phase 10** – real GPS device integration
(**I still need your tracker brand and model**).

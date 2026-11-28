# TrackPro GPS – Database schema (as built)

Version: **v0.6 – Phase 6** (30 Oct 2026). Tables marked *planned* are in the architecture (schema v0.2) but not created yet.

Every company-owned table has `company_id` and its model uses `BelongsToCompany`, which filters every query to the
logged-in user's company automatically (see `app/Models/Concerns/BelongsToCompany.php`).
Records are addressed from outside by `uid` (random ULID), never by the internal `id` number.

## Built so far (Phases 3–6, update 2)

| Table | Owner | Main columns | Indexes / rules |
|---|---|---|---|
| `companies` | Platform | uid, name, slug, status (trial/active/past_due/suspended/cancelled), timezone, country, contact_name, contact_email, contact_phone, max_vehicles, max_users | unique uid, unique slug, index status |
| `users` | company_id (NULL = Super Admin) | uid, name, email, phone, role (super_admin/company_admin/operator/viewer), is_active, password (bcrypt hash), remember_token, last_login_at, last_login_ip | unique uid, unique email, (company_id, role) |
| `password_reset_tokens` | – | email, token, created_at | Laravel standard |
| `sessions` | – | id, user_id, ip_address, user_agent, payload, last_activity | Laravel standard (database sessions) |
| `personal_access_tokens` | – | tokenable (user), name, token (SHA-256 hash), abilities, last_used_at, expires_at | unique token (Laravel Sanctum) |
| `audit_logs` | company_id (NULL = platform) | user_id, action, subject_type, subject_id, changes (JSON), ip_address, user_agent, created_at | (company_id, created_at) |
| `drivers` | company_id | uid, name, phone, email, license_no, license_expiry, status (active/inactive), notes, deleted_at | unique (company_id, license_no), (company_id, status) |
| `vehicles` | company_id | uid, registration_no, name, make, model, year, type, status, speed_limit_kmh, current_driver_id, deleted_at (soft delete) | unique (company_id, registration_no), unique current_driver_id, (company_id, status) |
| `device_models` | Platform | brand, model, protocol (key in config/gps_protocols.php), report_interval_s, notes | unique (brand, model) |
| `sim_cards` | Platform | uid, phone_number (SIM number), iccid, provider, apn, apn_username, apn_password (encrypted), status, notes | unique phone_number, unique iccid |
| `gps_devices` | company_id (NULL = in stock) | uid, vehicle_id, device_model_id, sim_card_id, imei, model, protocol, status (in_stock/assigned/installed/faulty/retired), is_simulated, ingest_token_hash, device_password (encrypted), firmware, notes, last_seen_at | unique imei, unique vehicle_id, unique sim_card_id, unique ingest_token_hash, (company_id, status) |
| `device_assignments` | Platform (records company_id) | gps_device_id, company_id, vehicle_id, assigned_at, unassigned_at, assigned_by, note | (gps_device_id, assigned_at), (company_id, assigned_at) |
| `vehicle_assignments` | company_id | vehicle_id, driver_id, assigned_at, unassigned_at, assigned_by | (company_id, vehicle_id, assigned_at), (company_id, driver_id, assigned_at) |
| `vehicle_latest_positions` | company_id | vehicle_id (primary key), gps_device_id, recorded_at, received_at, latitude, longitude, speed_kmh, heading, ignition, satellites, source, offline_alerted_at (Phase 6) | (company_id) – one row per vehicle, only replaced by a newer point |
| `plans` | Platform | uid, code, name, description, price_monthly, price_yearly, currency, max_vehicles, max_users, history_days, is_trial, is_active, sort_order | unique uid, unique code |
| `subscriptions` | company_id | uid, plan_id, status (active/expired/cancelled/replaced), billing_cycle (monthly/yearly/custom), starts_on, ends_on, vehicle_limit, user_limit, price, currency (limits and price COPIED from the plan), notes, last_alert_days (14/7/1), cancelled_at, created_by | (company_id, status), (status, ends_on); at most one active per company (enforced in SubscriptionService) |
| `geofences` | company_id | uid, name, type (circle/polygon), center_lat, center_lng, radius_m, polygon (JSON [[lat,lng],…]), min_lat, max_lat, min_lng, max_lng (bounding box), color, alert_on_enter, alert_on_exit, is_active, created_by | (company_id, is_active) |
| `geofence_vehicle_states` | company_id | geofence_id + vehicle_id (primary key), inside, changed_at, checked_at (GPS times) | removed with the geofence or vehicle; reset when the shape changes |
| `alerts` | company_id | uid, vehicle_id, geofence_id, type (geofence_enter/geofence_exit/vehicle_offline/vehicle_online/subscription_expiring/subscription_expired/company_suspended), severity, title, message, data (JSON), source (device/simulated/system), occurred_at, read_at, read_by, created_at | (company_id, occurred_at), (company_id, read_at), (company_id, type); deleted after 180 days |
| `vehicle_day_summaries` | company_id | vehicle_id, day (company time zone), timezone, speed_limit_kmh, distance_km, driving_s, idle_s, trips, max_speed_kmh, overspeed_count, overspeed_s, first_move_at, last_move_at, points, source (device/simulated/mixed/none), is_final, computed_at | unique (vehicle_id, day), (company_id, day) – a cache, can be rebuilt from gps_positions at any time |
| `ingest_rejections` | Platform | imei, protocol, reason, payload (JSON), ip_address, received_at (kept 7 days) | (received_at), (imei) |
| `gps_positions` | company_id (frozen at recording) | gps_device_id, vehicle_id, recorded_at, received_at, latitude, longitude (DECIMAL 10,7), speed_kmh, heading, altitude_m, satellites, ignition, source (device/simulated), extra (JSON) | unique (gps_device_id, recorded_at), (company_id, vehicle_id, recorded_at) |
| `settings` | Platform | key (unique, e.g. `brand.name`, `brand.color`, `brand.logo`), value | Super Admin only; cached (update 2 – branding) |

Update 2 also added `companies.logo_path` (nullable): the company's own logo, stored privately in `storage/app/private/branding/`.

Laravel also creates `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs` from its own migrations.

Change from schema v0.2: the JSON column on `gps_positions` is named `extra` (not `attributes`, which clashes with a Laravel model property).

## Planned (later phases)

`invoices`, `invoice_items`, `payments` (Phase 8).

Changes from schema v0.2 in Phase 6:
- `daily_vehicle_stats` is built as `vehicle_day_summaries` (a rebuildable cache). A separate `trips` table is not needed yet: trips are calculated from gps_positions per day.
- Geofences apply to all vehicles of a company, so `geofence_vehicle` is replaced by `geofence_vehicle_states` (who is inside now).
- `alert_rules` is not needed yet: the rules are the geofence switches (alert on entry/exit) and the offline time in `config/trackpro.php`. Per-company rules (e.g. overspeed alerts, email/SMS per alert type) can add it later.

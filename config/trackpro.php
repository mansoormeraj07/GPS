<?php

/*
|--------------------------------------------------------------------------
| TrackPro GPS settings
|--------------------------------------------------------------------------
| Menus for the two areas of the app. Each item has:
|   label  - text shown in the sidebar
|   route  - Laravel route name (see routes/web.php)
|   icon   - Lucide icon name (https://lucide.dev/icons)
|   phase  - when the page will be built (shown as "Soon" until then)
|   roles  - (optional) only these roles see the item
*/

return [

    // Default portal name. The Super Admin can change it on Settings → Branding (saved in the database).
    'name' => 'TrackPro GPS',

    // Shown on dashboards while their numbers are still sample (made-up) data.
    'sample_data' => true,

    // The phase that is finished; menu items with a higher phase show "Soon".
    'current_phase' => 6,

    // Device connection status (see app/Enums/ConnectionStatus.php)
    'connection' => [
        'online_minutes' => (int) env('TRACKPRO_ONLINE_MINUTES', 5),    // data within 5 min  = Online
        'offline_minutes' => (int) env('TRACKPRO_OFFLINE_MINUTES', 60), // no data for 60 min = Offline
    ],

    // Live tracking and trips (Phase 5)
    'tracking' => [
        'refresh_seconds' => (int) env('TRACKPRO_REFRESH_SECONDS', 10), // how often the live map asks for new positions
        'moving_speed_kmh' => 5,     // at or above = Moving
        'offline_minutes' => 10,     // no GPS point for this long = Offline
        'stop_minutes' => 5,         // standing still this long ends a trip
        'min_trip_km' => 0.2,        // shorter "trips" are ignored (GPS drift)
        'max_gap_minutes' => 30,     // a data gap longer than this splits a trip
    ],

    // Alerts (Phase 6)
    'alerts' => [
        'offline_minutes' => (int) env('TRACKPRO_OFFLINE_ALERT_MINUTES', 30), // no GPS data this long = "offline" alert
        'bell_refresh_seconds' => 60,                                         // how often the bell checks for new alerts
    ],

    // Reports (Phase 6)
    'reports' => [
        'max_days' => 31,                       // longest period for daily / distance / event reports
        'idle_min_minutes' => 5,                // engine on + standing still at least this long = idle
        'default_speed_limit_kmh' => 80,        // used when a vehicle has no speed limit of its own
    ],

    // GPS data ingest
    'ingest' => [
        // Secret shared with your Traccar gateway (forward.header). Empty = Traccar route switched off.
        'traccar_token' => env('TRACCAR_FORWARD_TOKEN', ''),
        // Public address of this app, shown in device set-up instructions
        'public_url' => env('APP_URL', 'http://localhost'),
        // Your Traccar VPS address, shown in device set-up instructions (later)
        'traccar_host' => env('TRACCAR_HOST', 'your-traccar-server-ip'),
    ],

    'admin_menu' => [
        'Overview' => [
            ['label' => 'Dashboard', 'route' => 'admin.dashboard', 'icon' => 'layout-dashboard', 'phase' => 2],
            ['label' => 'Live Map', 'route' => 'admin.live', 'icon' => 'map-pinned', 'phase' => 5],
        ],
        'Clients' => [
            ['label' => 'Companies', 'route' => 'admin.companies', 'icon' => 'building-2', 'phase' => 3],
            ['label' => 'Users', 'route' => 'admin.users', 'icon' => 'users', 'phase' => 3],
            ['label' => 'Subscriptions', 'route' => 'admin.subscriptions', 'icon' => 'credit-card', 'phase' => 6],
            ['label' => 'Plans', 'route' => 'admin.plans', 'icon' => 'package', 'phase' => 6],
        ],
        'Hardware' => [
            ['label' => 'GPS Devices', 'route' => 'admin.devices', 'icon' => 'cpu', 'phase' => 4],
            ['label' => 'Device Models', 'route' => 'admin.device-models', 'icon' => 'layers', 'phase' => 4],
            ['label' => 'SIM Cards', 'route' => 'admin.sims', 'icon' => 'smartphone', 'phase' => 4],
        ],
        'System' => [
            ['label' => 'Branding', 'route' => 'admin.branding', 'icon' => 'palette', 'phase' => 6],
            ['label' => 'Audit Log', 'route' => 'admin.audit', 'icon' => 'scroll-text', 'phase' => 9],
            ['label' => 'Platform Settings', 'route' => 'admin.settings', 'icon' => 'settings', 'phase' => 9],
        ],
    ],

    'client_menu' => [
        'Overview' => [
            ['label' => 'Dashboard', 'route' => 'client.dashboard', 'icon' => 'layout-dashboard', 'phase' => 2],
            ['label' => 'Live Tracking', 'route' => 'client.live', 'icon' => 'map-pinned', 'phase' => 5],
        ],
        'Fleet' => [
            ['label' => 'Vehicles', 'route' => 'client.vehicles.index', 'icon' => 'truck', 'phase' => 4],
            ['label' => 'Drivers', 'route' => 'client.drivers.index', 'icon' => 'id-card', 'phase' => 4],
            ['label' => 'Trip History', 'route' => 'client.trips', 'icon' => 'history', 'phase' => 5],
            ['label' => 'Route Playback', 'route' => 'client.playback', 'icon' => 'circle-play', 'phase' => 5],
        ],
        'Monitoring' => [
            ['label' => 'Geofences', 'route' => 'client.geofences.index', 'icon' => 'hexagon', 'phase' => 6],
            ['label' => 'Alerts', 'route' => 'client.alerts.index', 'icon' => 'bell', 'phase' => 6],
            ['label' => 'Reports', 'route' => 'client.reports.index', 'icon' => 'file-chart-column', 'phase' => 6],
        ],
        'Company' => [
            ['label' => 'Users', 'route' => 'client.users.index', 'icon' => 'users', 'phase' => 3, 'roles' => ['company_admin']],
            ['label' => 'Subscription', 'route' => 'client.subscription', 'icon' => 'credit-card', 'phase' => 6],
            ['label' => 'Company Logo', 'route' => 'client.branding', 'icon' => 'image', 'phase' => 6, 'roles' => ['company_admin']],
            ['label' => 'Settings', 'route' => 'client.settings', 'icon' => 'settings', 'phase' => 9],
        ],
    ],
];

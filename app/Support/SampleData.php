<?php

namespace App\Support;

/**
 * =====================================================================
 *  SAMPLE DATA – NOT REAL.
 *  Every number, company, vehicle and position in this file is made up
 *  so the dashboards can be designed before the database exists.
 *  From Phase 3 onwards each method is replaced by real database queries.
 * =====================================================================
 */
class SampleData
{
    /* ------------------------------------------------------------------
     |  A. SUPER ADMIN (platform-wide)
     * -----------------------------------------------------------------*/

    public static function adminStats(): array
    {
        return [
            'companies' => 48,
            'companies_new_this_month' => 4,
            'trial_companies' => 7,
            'clients' => 312,            // client user accounts across all companies
            'clients_new_this_month' => 21,
            'vehicles' => 1286,
            'vehicles_added_this_month' => 64,
            'online' => 1094,
            'offline' => 192,
            'active_subscriptions' => 37,
            'past_due_subscriptions' => 3,
            'monthly_recurring_revenue' => 96450, // AED, sample only
        ];
    }

    /** Total vehicles on the platform at the end of each of the last 12 months. */
    public static function vehicleGrowth(): array
    {
        $totals = [612, 655, 701, 748, 803, 861, 917, 978, 1036, 1104, 1222, 1286];
        $rows = [];
        foreach ($totals as $i => $total) {
            $rows[] = [
                'month' => now()->startOfMonth()->subMonths(11 - $i)->format('M y'),
                'vehicles' => $total,
            ];
        }

        return $rows;
    }

    public static function companiesByPlan(): array
    {
        return [
            ['plan' => 'Trial', 'companies' => 7],
            ['plan' => 'Basic', 'companies' => 19],
            ['plan' => 'Business', 'companies' => 18],
            ['plan' => 'Enterprise', 'companies' => 4],
        ];
    }

    public static function deviceStats(): array
    {
        return [
            'total' => 1420,
            'by_status' => [
                ['status' => 'Installed', 'count' => 1286],
                ['status' => 'In stock', 'count' => 74],
                ['status' => 'Lent, not installed', 'count' => 38],
                ['status' => 'Faulty / retired', 'count' => 22],
            ],
            'reporting_now' => 1094,      // sent data in the last 10 minutes
            'silent_over_24h' => 57,      // installed but no data for 24 hours
            'sim_cards_active' => 1374,
            'models' => [
                ['model' => 'Teltonika FMB920', 'protocol' => 'Teltonika (TCP)', 'count' => 612],
                ['model' => 'Concox GT06N', 'protocol' => 'GT06 (TCP)', 'count' => 418],
                ['model' => 'Queclink GV58LAU', 'protocol' => 'Queclink (TCP)', 'count' => 233],
                ['model' => 'Traccar Client (phone)', 'protocol' => 'OsmAnd (HTTP)', 'count' => 157],
            ],
        ];
    }

    public static function recentActivities(): array
    {
        $now = now();

        return [
            ['icon' => 'building-2', 'tone' => 'blue', 'title' => 'New company registered', 'detail' => 'Gulf Star Movers started a 14-day trial', 'time' => $now->copy()->subMinutes(6)],
            ['icon' => 'credit-card', 'tone' => 'green', 'title' => 'Payment recorded', 'detail' => 'AED 4,200 from Al Noor Logistics (INV-2026-0412)', 'time' => $now->copy()->subMinutes(38)],
            ['icon' => 'cpu', 'tone' => 'blue', 'title' => '12 devices lent', 'detail' => 'Teltonika FMB920 × 12 to Emirates Cold Chain', 'time' => $now->copy()->subHours(2)],
            ['icon' => 'triangle-alert', 'tone' => 'amber', 'title' => 'Subscription past due', 'detail' => 'Desert Rose Transport – invoice INV-2026-0388 unpaid', 'time' => $now->copy()->subHours(5)],
            ['icon' => 'user-plus', 'tone' => 'blue', 'title' => 'Client admin added', 'detail' => 'Sara Ahmed joined Palm Line Couriers', 'time' => $now->copy()->subHours(7)],
            ['icon' => 'wifi-off', 'tone' => 'red', 'title' => 'Device silent for 24 h', 'detail' => 'IMEI 860123456789012 (Falcon Rent a Car)', 'time' => $now->copy()->subHours(9)],
            ['icon' => 'ban', 'tone' => 'red', 'title' => 'Company suspended', 'detail' => 'Oasis Water Delivery – unpaid for 21 days', 'time' => $now->copy()->subDay()],
        ];
    }

    public static function topCompanies(): array
    {
        return [
            ['name' => 'Al Noor Logistics', 'plan' => 'Business', 'status' => 'active', 'vehicles' => 186, 'online' => 171],
            ['name' => 'Emirates Cold Chain', 'plan' => 'Enterprise', 'status' => 'active', 'vehicles' => 164, 'online' => 149],
            ['name' => 'Falcon Rent a Car', 'plan' => 'Business', 'status' => 'active', 'vehicles' => 121, 'online' => 92],
            ['name' => 'Palm Line Couriers', 'plan' => 'Business', 'status' => 'active', 'vehicles' => 98, 'online' => 90],
            ['name' => 'Desert Rose Transport', 'plan' => 'Basic', 'status' => 'past_due', 'vehicles' => 24, 'online' => 19],
            ['name' => 'Gulf Star Movers', 'plan' => 'Trial', 'status' => 'trial', 'vehicles' => 3, 'online' => 3],
        ];
    }

    /* ------------------------------------------------------------------
     |  B. CLIENT (one company)
     * -----------------------------------------------------------------*/

    public static function clientCompany(): array
    {
        return ['name' => 'Al Noor Logistics', 'plan' => 'Business', 'user' => 'Omar Haddad', 'role' => 'Company Admin'];
    }

    /** 24 vehicles around Dubai with a realistic status mix. Same result every time. */
    public static function clientVehicles(): array
    {
        mt_srand(20261030);

        $hubs = [
            [25.0108, 55.0617], [25.1404, 55.2302], [25.2697, 55.3095], [25.1857, 55.2665],
            [24.9900, 55.1700], [25.2833, 55.3833], [25.1186, 55.3801], [25.3100, 55.4200],
        ];
        $models = ['Isuzu NPR', 'Mitsubishi Canter', 'Toyota Hiace', 'Nissan Urvan', 'Toyota Hilux', 'Toyota Camry'];
        $drivers = ['Ahmed Khan', 'Rashid Ali', 'Imran Shaikh', 'Joseph Mathew', 'Bilal Hussain', 'Suresh Kumar',
            'Omar Farooq', 'Arjun Nair', 'Hassan Raza', 'Mohammed Saleem', 'Faisal Iqbal', 'Ravi Menon',
            'Tariq Mahmood', 'Anil Thomas', 'Yusuf Qasim', 'Kamal Perera', 'Sajid Mir', 'Vikram Rao',
            'Naveed Akhtar', 'George Varghese', 'Zubair Ahmed', 'Rahul Das', 'Khalid Noor', 'Manoj Pillai'];
        $letters = ['A', 'B', 'C', 'D', 'F', 'H', 'K', 'L', 'M', 'N'];

        $rand = fn (float $min, float $max) => $min + mt_rand() / mt_getrandmax() * ($max - $min);
        $vehicles = [];

        for ($i = 0; $i < 24; $i++) {
            $hub = $hubs[mt_rand(0, count($hubs) - 1)];
            $roll = $rand(0, 1);
            $status = $roll < 0.55 ? 'moving' : ($roll < 0.8 ? 'idle' : 'offline');
            $minutesAgo = $status === 'offline' ? (int) $rand(35, 600) : (int) $rand(0, 1);

            $vehicles[] = [
                'id' => $i + 1,
                'registration' => sprintf('DXB %s %05d', $letters[mt_rand(0, 9)], mt_rand(10000, 99999)),
                'model' => $models[mt_rand(0, count($models) - 1)],
                'driver' => $drivers[$i],
                'status' => $status,
                'speed' => $status === 'moving' ? (int) $rand(25, 105) : 0,
                'heading' => (int) $rand(0, 359),
                'ignition' => $status === 'moving' || ($status === 'idle' && $rand(0, 1) < 0.6),
                'lat' => round($hub[0] + $rand(-0.035, 0.035), 6),
                'lng' => round($hub[1] + $rand(-0.035, 0.035), 6),
                'distance_today' => round($rand(18, 240), 1),
                'last_update' => now()->subMinutes($minutesAgo),
            ];
        }
        mt_srand();

        return $vehicles;
    }

    public static function clientStats(array $vehicles): array
    {
        $count = fn (string $s) => count(array_filter($vehicles, fn ($v) => $v['status'] === $s));
        $moving = $count('moving');
        $idle = $count('idle');

        return [
            'total' => count($vehicles),
            'online' => $moving + $idle,
            'offline' => $count('offline'),
            'moving' => $moving,
            'idle' => $idle,
            'distance_today' => array_sum(array_column($vehicles, 'distance_today')),
            'distance_yesterday' => 3712.4,
        ];
    }

    public static function clientAlerts(array $vehicles): array
    {
        $now = now();
        $reg = fn (int $i) => $vehicles[$i]['registration'];

        return [
            ['type' => 'Overspeed', 'icon' => 'gauge', 'severity' => 'critical', 'vehicle' => $reg(3), 'message' => '128 km/h on Sheikh Mohammed Bin Zayed Rd (limit 110)', 'time' => $now->copy()->subMinutes(4)],
            ['type' => 'Geofence exit', 'icon' => 'log-out', 'severity' => 'warning', 'vehicle' => $reg(7), 'message' => 'Left "Jebel Ali Depot"', 'time' => $now->copy()->subMinutes(11)],
            ['type' => 'Long idle', 'icon' => 'timer', 'severity' => 'warning', 'vehicle' => $reg(11), 'message' => 'Idling 42 min with ignition on', 'time' => $now->copy()->subMinutes(19)],
            ['type' => 'Offline', 'icon' => 'wifi-off', 'severity' => 'critical', 'vehicle' => $reg(15), 'message' => 'No GPS data for 35 minutes', 'time' => $now->copy()->subMinutes(36)],
            ['type' => 'Ignition on', 'icon' => 'power', 'severity' => 'info', 'vehicle' => $reg(2), 'message' => 'Engine started at Al Quoz Warehouse', 'time' => $now->copy()->subMinutes(52)],
            ['type' => 'Geofence entry', 'icon' => 'log-in', 'severity' => 'info', 'vehicle' => $reg(5), 'message' => 'Entered "Deira Customer Zone"', 'time' => $now->copy()->subMinutes(67)],
        ];
    }

    /** Fleet kilometres for each of the last 7 days; the last bar is today (so it matches the KPI card). */
    public static function dailyDistance(float $today, float $yesterday): array
    {
        $km = [3305, 3412, 3655, 3529, 3790, $yesterday, $today];
        $rows = [];
        foreach ($km as $i => $value) {
            $day = now()->subDays(6 - $i);
            $rows[] = ['day' => $i === 6 ? 'Today' : $day->format('D'), 'date' => $day->format('d M'), 'km' => round($value)];
        }

        return $rows;
    }

    /** Vehicles moving / idle / offline for each hour of today so far. */
    public static function hourlyActivity(int $total): array
    {
        mt_srand(77);
        $rows = [];
        $hours = (int) now()->format('G') + 1;
        for ($h = 0; $h < $hours; $h++) {
            $busy = $h >= 6 && $h <= 20;
            $moving = $busy ? (int) round($total * (0.45 + 0.3 * sin(($h - 6) / 14 * M_PI)) + mt_rand(-1, 1)) : mt_rand(0, 2);
            $offline = $busy ? mt_rand(2, 5) : mt_rand(9, 13);
            $moving = max(0, min($total - $offline, $moving));
            $rows[] = [
                'hour' => sprintf('%02d:00', $h),
                'moving' => $moving,
                'idle' => $total - $moving - $offline,
                'offline' => $offline,
            ];
        }
        mt_srand();

        return $rows;
    }
}

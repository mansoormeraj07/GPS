<?php

namespace App\Dashboard;

use App\Enums\CompanyStatus;
use App\Enums\DeviceStatus;
use App\Models\Alert;
use App\Models\AuditLog;
use App\Models\Company;
use App\Models\GpsDevice;
use App\Models\SimCard;
use App\Models\Subscription;
use App\Models\User;
use App\Models\Vehicle;
use App\Reports\DaySummaryStore;
use App\Reports\ReportService;
use App\Tracking\LiveFleet;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * REAL numbers for both dashboards (replaces the Phase 2 sample data).
 * Returns the same shapes the dashboard views were designed with.
 *
 *  - company(): only the logged-in company's vehicles (company filter applies automatically)
 *  - platform(): all companies (Super Admin, platform context)
 *
 * Numbers that need GPS history (distance, hourly activity) are cached for 5 minutes,
 * so opening the dashboard stays fast on shared hosting.
 */
class DashboardData
{
    public const CACHE_SECONDS = 300;

    public function __construct(private LiveFleet $fleet, private DaySummaryStore $days) {}

    // =================================================================== company dashboard

    public function company(Company $company): array
    {
        $tz = $company->timezone ?: 'UTC';
        $live = $this->fleet->build(Vehicle::query());
        $history = Cache::remember("dashboard:company:{$company->id}", self::CACHE_SECONDS, fn () => $this->companyHistory($company, $tz));

        $vehicles = [];
        $models = Vehicle::query()->get(['id', 'uid', 'make', 'model', 'name'])->keyBy('uid');
        foreach ($live['vehicles'] as $row) {
            $v = $models[$row['id']] ?? null;
            $vehicles[] = [
                'id' => $row['id'],
                'registration' => $row['registration_no'],
                'model' => trim(($v?->make ?? '').' '.($v?->model ?? '')) ?: ($row['name'] ?: ucfirst((string) $row['type'])),
                'driver' => $row['driver'] ?: '—',
                'status' => $row['status'],
                'speed' => (int) ($row['speed_kmh'] ?? 0),
                'heading' => $row['heading'] ?? 0,
                'ignition' => (bool) $row['ignition'],
                'lat' => $row['lat'],
                'lng' => $row['lng'],
                'source' => $row['source'],
                'distance_today' => $history['today_by_vehicle'][$row['id']] ?? 0.0,
                'last_update' => $row['recorded_ts'] ? Carbon::createFromTimestamp($row['recorded_ts']) : null,
            ];
        }

        $c = $live['counts'];

        return [
            'vehicles' => $vehicles,
            'stats' => [
                'total' => $c['total'],
                'online' => $c['moving'] + $c['idle'],
                'offline' => $c['offline'],
                'moving' => $c['moving'],
                'idle' => $c['idle'],
                'simulated' => $c['simulated'],
                'distance_today' => $history['today_km'],
                'distance_yesterday' => $history['yesterday_km'],
            ],
            'alerts' => $this->companyAlerts($tz),
            'dailyDistance' => $history['daily'],
            'hourlyActivity' => $this->hourlyActivity($company, $tz, $c['total']),
        ];
    }

    /** Distance per day for the last 7 days (today included) – from the daily summaries used by the reports. */
    private function companyHistory(Company $company, string $tz): array
    {
        $vehicles = Vehicle::query()->get();
        $daily = [];
        $todayByVehicle = [];
        $today = now($tz)->startOfDay();

        foreach (range(6, 0) as $back) {
            $day = $today->copy()->subDays($back);
            $km = 0.0;
            if ($vehicles->count() <= 300) {   // very large fleets: see the Reports page instead
                foreach ($vehicles as $vehicle) {
                    $s = $this->days->get($vehicle, $day, $tz, ReportService::speedLimit($vehicle));
                    $km += $s['distance_km'];
                    if ($back === 0) {
                        $todayByVehicle[$vehicle->uid] = round($s['distance_km'], 1);
                    }
                }
            }
            $daily[] = ['day' => $back === 0 ? 'Today' : $day->format('D'), 'date' => $day->format('d M'), 'km' => round($km)];
        }

        return [
            'daily' => $daily,
            'today_km' => (float) $daily[6]['km'],
            'yesterday_km' => (float) $daily[5]['km'],
            'today_by_vehicle' => $todayByVehicle,
        ];
    }

    private function companyAlerts(string $tz): array
    {
        return Alert::with('vehicle:id,registration_no')
            ->orderByDesc('occurred_at')->orderByDesc('id')
            ->limit(6)->get()
            ->map(fn (Alert $a) => [
                'type' => $a->type->label().($a->source === 'simulated' ? ' · Simulated' : ''),
                'icon' => $a->type->icon(),
                'severity' => in_array($a->severity, ['critical', 'warning', 'info'], true) ? $a->severity : 'info',
                'vehicle' => $a->vehicle?->registration_no ?? 'Account',
                'message' => $a->title,
                'time' => $a->occurred_at,
            ])->all();
    }

    /**
     * Vehicles moving / idle / offline for each hour of today (company time zone):
     * moving = reached the moving speed in that hour, idle = sent data but did not move, offline = no data.
     */
    private function hourlyActivity(Company $company, string $tz, int $total): array
    {
        return Cache::remember("dashboard:hourly:{$company->id}", self::CACHE_SECONDS, function () use ($company, $tz, $total) {
            $start = now($tz)->startOfDay();
            $moving = (float) config('trackpro.tracking.moving_speed_kmh', 5);

            $rows = DB::table('gps_positions')
                ->where('company_id', $company->id)
                ->whereNotNull('vehicle_id')
                ->where('recorded_at', '>=', $start->copy()->utc()->format('Y-m-d H:i:s'))
                ->selectRaw('vehicle_id, substr(recorded_at, 1, 13) as h, max(speed_kmh) as top')
                ->groupBy('vehicle_id', 'h')
                ->get();

            $byHour = [];
            foreach ($rows as $r) {
                $hour = (int) Carbon::parse($r->h.':00:00', 'UTC')->setTimezone($tz)->format('G');
                $state = (float) $r->top >= $moving ? 'moving' : 'idle';
                if (($byHour[$hour][$r->vehicle_id] ?? null) !== 'moving') {
                    $byHour[$hour][$r->vehicle_id] = $state;
                }
            }

            $out = [];
            for ($h = 0; $h <= (int) now($tz)->format('G'); $h++) {
                $states = array_count_values($byHour[$h] ?? []);
                $m = $states['moving'] ?? 0;
                $i = $states['idle'] ?? 0;
                $out[] = ['hour' => sprintf('%02d:00', $h), 'moving' => $m, 'idle' => $i, 'offline' => max(0, $total - $m - $i)];
            }

            return $out;
        });
    }

    // =================================================================== Super Admin dashboard

    public function platform(): array
    {
        // Only plain values (numbers, text, arrays) go into the cache: Laravel 13 does not
        // restore objects such as dates from the cache. Times are kept as Unix timestamps.
        $data = Cache::remember('dashboard:platform:v2', 120, fn () => [
            'stats' => $this->platformStats(),
            'vehicleGrowth' => $this->vehicleGrowth(),
            'companiesByPlan' => $this->companiesByPlan(),
            'deviceStats' => $this->deviceStats(),
            'activities' => $this->recentActivities(),
            'topCompanies' => $this->topCompanies(),
        ]);

        $data['activities'] = array_map(
            fn (array $a) => ['time' => Carbon::createFromTimestamp((int) $a['time'], config('app.timezone'))] + $a,
            $data['activities'] ?? []
        );

        return $data;
    }

    private function onlineVehicleIds(): array
    {
        $since = now()->subMinutes((int) config('trackpro.tracking.offline_minutes', 10))->utc()->format('Y-m-d H:i:s');

        return DB::table('vehicle_latest_positions as l')
            ->join('vehicles as v', 'v.id', '=', 'l.vehicle_id')
            ->whereNull('v.deleted_at')
            ->where('l.recorded_at', '>=', $since)
            ->pluck('l.vehicle_id')->all();
    }

    private function platformStats(): array
    {
        $monthStart = now()->startOfMonth();
        $vehicles = Vehicle::withoutGlobalScopes()->whereNull('deleted_at');
        $total = (clone $vehicles)->count();
        $online = count($this->onlineVehicleIds());

        return [
            'companies' => Company::count(),
            'companies_new_this_month' => Company::where('created_at', '>=', $monthStart)->count(),
            'trial_companies' => Company::where('status', CompanyStatus::Trial->value)->count(),
            'clients' => User::whereNotNull('company_id')->count(),
            'clients_new_this_month' => User::whereNotNull('company_id')->where('created_at', '>=', $monthStart)->count(),
            'vehicles' => $total,
            'vehicles_added_this_month' => (clone $vehicles)->where('created_at', '>=', $monthStart)->count(),
            'online' => $online,
            'offline' => max(0, $total - $online),
            'active_subscriptions' => Subscription::where('status', 'active')->count(),
            'past_due_subscriptions' => Company::where('status', CompanyStatus::PastDue->value)->count(),
            'monthly_recurring_revenue' => (float) Subscription::where('status', 'active')
                ->selectRaw("sum(case when billing_cycle = 'yearly' then price / 12 else price end) as mrr")->value('mrr'),
        ];
    }

    /** Vehicles on the platform at the end of each of the last 12 months. */
    private function vehicleGrowth(): array
    {
        $rows = [];
        foreach (range(11, 0) as $back) {
            $month = now()->startOfMonth()->subMonths($back);
            $end = $month->copy()->endOfMonth();
            $rows[] = [
                'month' => $month->format('M y'),
                'vehicles' => Vehicle::withoutGlobalScopes()
                    ->where('created_at', '<=', $end)
                    ->where(fn ($q) => $q->whereNull('deleted_at')->orWhere('deleted_at', '>', $end))
                    ->count(),
            ];
        }

        return $rows;
    }

    private function companiesByPlan(): array
    {
        $rows = Subscription::where('subscriptions.status', 'active')
            ->join('plans', 'plans.id', '=', 'subscriptions.plan_id')
            ->selectRaw('plans.name as plan, count(distinct subscriptions.company_id) as companies')
            ->groupBy('plans.name', 'plans.sort_order')
            ->orderBy('plans.sort_order')
            ->get()
            ->map(fn ($r) => ['plan' => $r->plan, 'companies' => (int) $r->companies])
            ->all();

        $without = Company::whereDoesntHave('activeSubscriptions')->count();
        if ($without > 0) {
            $rows[] = ['plan' => 'No plan', 'companies' => $without];
        }

        return $rows;
    }

    private function deviceStats(): array
    {
        $devices = GpsDevice::withoutGlobalScopes();
        $count = fn (array $statuses) => (clone $devices)->whereIn('status', $statuses)->count();
        $protocols = (array) config('gps_protocols', []);

        return [
            'total' => (clone $devices)->count(),
            'by_status' => [
                ['status' => 'Installed', 'count' => $count([DeviceStatus::Installed->value])],
                ['status' => 'In stock', 'count' => $count([DeviceStatus::InStock->value])],
                ['status' => 'Lent, not installed', 'count' => $count([DeviceStatus::Assigned->value])],
                ['status' => 'Faulty / retired', 'count' => $count([DeviceStatus::Faulty->value, DeviceStatus::Retired->value])],
            ],
            'reporting_now' => (clone $devices)->where('last_seen_at', '>=', now()->subMinutes((int) config('trackpro.tracking.offline_minutes', 10)))->count(),
            'silent_over_24h' => (clone $devices)->where('status', DeviceStatus::Installed->value)
                ->where(fn ($q) => $q->whereNull('last_seen_at')->orWhere('last_seen_at', '<', now()->subDay()))->count(),
            'sim_cards_active' => SimCard::where('status', 'active')->count(),
            'models' => (clone $devices)
                ->selectRaw('model, protocol, count(*) as n')
                ->groupBy('model', 'protocol')
                ->orderByDesc('n')
                ->limit(5)
                ->get()
                ->map(fn ($r) => [
                    'model' => $r->model ?: 'Unknown model',
                    'protocol' => $protocols[$r->protocol]['label'] ?? (string) $r->protocol,
                    'count' => (int) $r->n,
                ])->all(),
        ];
    }

    /** Latest entries of the audit log, in words. */
    private function recentActivities(): array
    {
        $logs = AuditLog::orderByDesc('id')->limit(7)->get();
        $companies = Company::whereIn('id', $logs->pluck('company_id')->filter()->unique())->pluck('name', 'id');

        return $logs->map(function (AuditLog $log) use ($companies) {
            [$icon, $tone] = match (true) {
                str_starts_with($log->action, 'company.suspended'), str_ends_with($log->action, '.cancelled') => ['ban', 'red'],
                str_starts_with($log->action, 'company.') => ['building-2', 'blue'],
                str_starts_with($log->action, 'subscription.expired') => ['triangle-alert', 'amber'],
                str_starts_with($log->action, 'subscription.'), str_starts_with($log->action, 'plan.') => ['credit-card', 'green'],
                str_starts_with($log->action, 'device.') => ['cpu', 'blue'],
                str_starts_with($log->action, 'user.'), str_starts_with($log->action, 'auth.') => ['user-plus', 'blue'],
                default => ['activity', 'blue'],
            };
            $changes = is_array($log->changes) ? $log->changes : [];
            $detail = collect([$companies[$log->company_id] ?? null, $changes['name'] ?? $changes['registration_no'] ?? $changes['plan'] ?? $changes['code'] ?? null])
                ->filter()->join(' · ');

            return [
                'icon' => $icon,
                'tone' => $tone,
                'title' => ucfirst(str_replace(['.', '_'], ' ', $log->action)),
                'detail' => $detail ?: ($log->subject_type ? $log->subject_type.' #'.$log->subject_id : 'Platform'),
                'time' => ($log->created_at ?? now())->getTimestamp(),   // plain number for the cache
            ];
        })->all();
    }

    private function topCompanies(): array
    {
        $online = array_flip($this->onlineVehicleIds());
        $vehicleRows = DB::table('vehicles')->whereNull('deleted_at')->get(['id', 'company_id']);
        $perCompany = [];
        foreach ($vehicleRows as $v) {
            $perCompany[$v->company_id]['vehicles'] = ($perCompany[$v->company_id]['vehicles'] ?? 0) + 1;
            $perCompany[$v->company_id]['online'] = ($perCompany[$v->company_id]['online'] ?? 0) + (isset($online[$v->id]) ? 1 : 0);
        }

        return Company::with('currentSubscription.plan')->get()
            ->map(fn (Company $c) => [
                'name' => $c->name,
                'plan' => $c->currentSubscription?->plan?->name ?? 'No plan',
                'status' => $c->status->value,
                'vehicles' => $perCompany[$c->id]['vehicles'] ?? 0,
                'online' => $perCompany[$c->id]['online'] ?? 0,
            ])
            ->sortByDesc('vehicles')->take(6)->values()->all();
    }
}

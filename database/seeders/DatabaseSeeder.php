<?php

namespace Database\Seeders;

use App\Enums\CompanyStatus;
use App\Enums\DeviceStatus;
use App\Models\Company;
use App\Models\DeviceModel;
use App\Models\Driver;
use App\Models\Geofence;
use App\Models\GpsDevice;
use App\Models\Plan;
use App\Models\SimCard;
use App\Models\User;
use App\Models\Vehicle;
use App\Services\DeviceAssignmentService;
use App\Services\DriverAssignmentService;
use App\Support\TenantContext;
use Illuminate\Database\Seeder;

/**
 * DEMO DATA for your own computer. Run with:  php artisan migrate:fresh --seed
 *
 *   - 1 Super Admin
 *   - Device model catalogue (Teltonika, Concox, Queclink, Coban, Traccar Client, TrackPro simulator)
 *   - 2 companies, each with admin / operator / viewer users, 5 vehicles, 4 drivers
 *   - 12 SIM cards and 14 SIMULATED GPS devices: 10 installed, 1 lent but spare, 3 in stock
 *   - 1 demo device with a KNOWN token, to test the ingest API by hand
 *
 *   - 4 subscription plans; Al Noor on "Business" (yearly), Gulf Star on "Trial" ending in 6 days
 *   - Geofences for both companies
 *
 * Then 3 hours of SIMULATED GPS history are created by the demo simulator (which also
 * creates simulated geofence alerts), followed by the offline and subscription checks.
 */
class DatabaseSeeder extends Seeder
{
    public const DEMO_PASSWORD = 'TrackPro2026';

    /** Known token for the first Al Noor demo device (LOCAL TESTING ONLY). */
    public const DEMO_DEVICE_TOKEN = 'tpd_demo_alnoor_device_token_for_local_tests_only';

    public function run(): void
    {
        app(TenantContext::class)->runAsPlatform(function () {
            User::factory()->superAdmin()->create([
                'name' => 'Platform Owner',
                'email' => env('SUPERADMIN_EMAIL', 'admin@trackpro.test'),
                'password' => self::DEMO_PASSWORD,
            ]);

            $this->seedDeviceModels();
            $sims = SimCard::factory()->count(12)->create();

            $alnoor = $this->seedCompany('Al Noor Logistics', 'alnoor', CompanyStatus::Active, 'Omar Haddad');
            $gulfstar = $this->seedCompany('Gulf Star Movers', 'gulfstar', CompanyStatus::Trial, 'Sara Ahmed');

            $simulator = DeviceModel::where('protocol', 'simulator')->firstOrFail();
            $simIndex = 0;

            foreach ([$alnoor, $gulfstar] as $company) {
                $vehicles = Vehicle::withoutGlobalScopes()->where('company_id', $company->id)->get();
                $drivers = Driver::withoutGlobalScopes()->where('company_id', $company->id)->get();

                foreach ($vehicles as $i => $vehicle) {
                    $device = $this->newDevice($simulator, $sims[$simIndex++] ?? null);
                    app(DeviceAssignmentService::class)->lend($device, $company);
                    app(DeviceAssignmentService::class)->install($device, $vehicle);

                    if (isset($drivers[$i])) {
                        app(DriverAssignmentService::class)->assign($vehicle, $drivers[$i]);
                    }
                }
            }

            // One spare device lent to Al Noor (not in a vehicle) and three in platform stock
            app(DeviceAssignmentService::class)->lend($this->newDevice($simulator, $sims[$simIndex++] ?? null), $alnoor);
            $teltonika = DeviceModel::where('protocol', 'teltonika')->first();
            $this->newDevice($teltonika, $sims[$simIndex++] ?? null, false);
            $this->newDevice($teltonika, null, false);
            $this->newDevice(DeviceModel::where('protocol', 'osmand')->first(), null, false);

            // Known token on Al Noor's first device, for trying the ingest API by hand
            $first = GpsDevice::where('company_id', $alnoor->id)->whereNotNull('vehicle_id')->orderBy('id')->first();
            $first->ingest_token_hash = hash('sha256', self::DEMO_DEVICE_TOKEN);
            $first->save();

            // Phase 6: plans, subscriptions, geofences
            $this->seedPlansAndSubscriptions($alnoor, $gulfstar);
            $this->seedGeofences($alnoor, $gulfstar);
        });

        $this->command?->info('Demo logins (password for all: '.self::DEMO_PASSWORD.'):');
        $this->command?->table(['Email', 'Role', 'Company'], [
            ['admin@trackpro.test', 'Super Admin', '–'],
            ['admin@alnoor.test', 'Company Admin', 'Al Noor Logistics'],
            ['operator@alnoor.test', 'Operator', 'Al Noor Logistics'],
            ['viewer@alnoor.test', 'Viewer', 'Al Noor Logistics'],
            ['admin@gulfstar.test', 'Company Admin', 'Gulf Star Movers'],
        ]);
        $this->command?->info('Demo device token (Al Noor, first vehicle): '.self::DEMO_DEVICE_TOKEN);

        // 3 hours of SIMULATED history, so Trip History and Route Playback have data straight away
        $result = app(\App\Gps\DeviceSimulator::class)->backfill(3);
        $this->command?->info("Created {$result['positions']} simulated GPS positions (3 hours of demo history).");

        // Phase 6: offline alerts (silent demo devices) and the subscription check (Gulf Star's trial ends soon)
        $offline = app(\App\Alerts\OfflineMonitor::class)->run();
        $subs = app(\App\Billing\SubscriptionService::class)->checkExpiries();
        $alerts = app(TenantContext::class)->runAsPlatform(fn () => \App\Models\Alert::count());
        $this->command?->info("Alerts created: {$alerts} (offline: {$offline['offline']}, subscription warnings: {$subs['warned']}). Demo alerts are marked \"Simulated\".");
        $this->command?->info('Keep demo vehicles moving with:  php artisan trackpro:simulate --loop');
    }

    private function seedDeviceModels(): void
    {
        foreach ([
            ['TrackPro', 'Simulator', 'simulator', 60],
            ['Teltonika', 'FMB920', 'teltonika', 30],
            ['Teltonika', 'FMC130', 'teltonika', 30],
            ['Concox', 'GT06N', 'gt06', 30],
            ['Queclink', 'GV58LAU', 'gl200', 30],
            ['Coban', 'TK103', 'gps103', 60],
            ['Sinotrack', 'ST-901', 'h02', 30],
            ['Traccar', 'Client app (phone)', 'osmand', 30],
            ['Generic', 'HTTP JSON device', 'trackpro_json', 30],
        ] as [$brand, $model, $protocol, $interval]) {
            DeviceModel::create(['brand' => $brand, 'model' => $model, 'protocol' => $protocol, 'report_interval_s' => $interval]);
        }
    }

    private function newDevice(DeviceModel $model, ?SimCard $sim, bool $simulated = true): GpsDevice
    {
        $device = GpsDevice::factory()->make([
            'device_model_id' => $model->id,
            'model' => $model->fullName(),
            'protocol' => $model->protocol,
            'sim_card_id' => $sim?->id,
            'is_simulated' => $simulated,
            'status' => DeviceStatus::InStock,
        ]);
        $device->issueIngestToken();
        $device->save();

        return $device;
    }

    private function seedPlansAndSubscriptions(Company $alnoor, Company $gulfstar): void
    {
        $plans = [];
        foreach ([
            ['trial', 'Trial', 'Try TrackPro free for 30 days', 0, null, 5, 3, 30, true, 0],
            ['starter', 'Starter', 'For small fleets', 149, 1490, 10, 3, 90, false, 1],
            ['business', 'Business', 'For growing fleets', 399, 3990, 50, 10, 180, false, 2],
            ['enterprise', 'Enterprise', 'For large fleets', 999, 9990, 250, 50, 365, false, 3],
        ] as [$code, $name, $description, $monthly, $yearly, $vehicles, $users, $history, $trial, $order]) {
            $plans[$code] = Plan::create([
                'code' => $code, 'name' => $name, 'description' => $description,
                'price_monthly' => $monthly, 'price_yearly' => $yearly, 'currency' => 'AED',
                'max_vehicles' => $vehicles, 'max_users' => $users, 'history_days' => $history,
                'is_trial' => $trial, 'is_active' => true, 'sort_order' => $order,
            ]);
        }

        $billing = app(\App\Billing\SubscriptionService::class);
        $billing->assign($alnoor, $plans['business'], [
            'billing_cycle' => 'yearly',
            'starts_on' => now('Asia/Dubai')->subMonths(2)->toDateString(),
            'notes' => 'Demo subscription',
        ]);
        $billing->assign($gulfstar, $plans['trial'], [
            'billing_cycle' => 'custom',
            'starts_on' => now('Asia/Dubai')->subDays(24)->toDateString(),
            'ends_on' => now('Asia/Dubai')->addDays(6)->toDateString(),   // ends soon: shows the expiry warning
            'notes' => 'Demo trial',
        ]);
    }

    /** Demo areas inside the region where the demo vehicles drive (Dubai). */
    private function seedGeofences(Company $alnoor, Company $gulfstar): void
    {
        $make = function (Company $company, array $attributes) {
            $geofence = new Geofence($attributes + ['alert_on_enter' => true, 'alert_on_exit' => true, 'is_active' => true]);
            $geofence->company_id = $company->id;
            $geofence->save();
        };

        $make($alnoor, ['name' => 'Central Dubai zone', 'type' => 'polygon', 'color' => '#2f7bff',
            'polygon' => [[25.150, 55.240], [25.150, 55.340], [25.240, 55.360], [25.255, 55.270], [25.215, 55.230]]]);
        $make($alnoor, ['name' => 'Al Quoz depot', 'type' => 'circle', 'color' => '#0ca30c',
            'center_lat' => 25.1380, 'center_lng' => 55.2350, 'radius_m' => 2500]);
        $make($alnoor, ['name' => 'Airport cargo area', 'type' => 'circle', 'color' => '#e09a00',
            'center_lat' => 25.2530, 'center_lng' => 55.3650, 'radius_m' => 3000, 'alert_on_exit' => false]);

        $make($gulfstar, ['name' => 'Gulf Star warehouse', 'type' => 'circle', 'color' => '#7c3aed',
            'center_lat' => 25.1900, 'center_lng' => 55.3000, 'radius_m' => 4000]);
    }

    private function seedCompany(string $name, string $key, CompanyStatus $status, string $adminName): Company
    {
        $company = Company::factory()->create([
            'name' => $name,
            'slug' => $key,
            'status' => $status,
            'contact_name' => $adminName,
            'contact_email' => "admin@{$key}.test",
            'max_vehicles' => 50,
            'max_users' => 10,
        ]);

        User::factory()->for($company)->create(['name' => $adminName, 'email' => "admin@{$key}.test", 'password' => self::DEMO_PASSWORD]);
        User::factory()->for($company)->operator()->create(['email' => "operator@{$key}.test", 'password' => self::DEMO_PASSWORD]);
        User::factory()->for($company)->viewer()->create(['email' => "viewer@{$key}.test", 'password' => self::DEMO_PASSWORD]);

        Vehicle::factory()->count(5)->for($company)->create();
        Driver::factory()->count(4)->for($company)->create();

        return $company;
    }
}

<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\DeviceModel;
use App\Models\Plan;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Database\Seeder;
use RuntimeException;

/**
 * LIVE SERVER setup (no demo data). Run once with:
 *   php artisan db:seed --class=ProductionSeeder --force
 *
 * Creates (only what is missing – safe to run again):
 *   - the GPS device model catalogue
 *   - the 4 subscription plans (edit prices later under Super Admin → Plans)
 *   - ONE Super Admin with the e-mail from SUPERADMIN_EMAIL in .env and a RANDOM password,
 *     which is printed once. No demo companies, no known passwords.
 */
class ProductionSeeder extends Seeder
{
    public function run(): void
    {
        $email = strtolower(trim((string) env('SUPERADMIN_EMAIL', '')));
        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('Add SUPERADMIN_EMAIL=your@email to the .env file first.');
        }

        app(TenantContext::class)->runAsPlatform(function () use ($email) {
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
                DeviceModel::firstOrCreate(['brand' => $brand, 'model' => $model], ['protocol' => $protocol, 'report_interval_s' => $interval]);
            }
            $this->command?->info('Device models: '.DeviceModel::count());

            foreach ([
                ['trial', 'Trial', 'Try TrackPro free for 30 days', 0, null, 5, 3, 30, true, 0],
                ['starter', 'Starter', 'For small fleets', 149, 1490, 10, 3, 90, false, 1],
                ['business', 'Business', 'For growing fleets', 399, 3990, 50, 10, 180, false, 2],
                ['enterprise', 'Enterprise', 'For large fleets', 999, 9990, 250, 50, 365, false, 3],
            ] as [$code, $name, $description, $monthly, $yearly, $vehicles, $users, $history, $trial, $order]) {
                Plan::firstOrCreate(['code' => $code], [
                    'name' => $name, 'description' => $description, 'price_monthly' => $monthly, 'price_yearly' => $yearly,
                    'currency' => 'AED', 'max_vehicles' => $vehicles, 'max_users' => $users, 'history_days' => $history,
                    'is_trial' => $trial, 'is_active' => true, 'sort_order' => $order,
                ]);
            }
            $this->command?->info('Plans: '.Plan::count());

            if (User::where('email', $email)->exists()) {
                $this->command?->warn("A user with {$email} already exists – password NOT changed.");

                return;
            }

            $password = self::randomPassword();
            $user = new User(['name' => 'Platform Owner', 'email' => $email, 'password' => $password]);
            $user->role = Role::SuperAdmin;
            $user->company_id = null;
            $user->is_active = true;
            $user->email_verified_at = now();
            $user->save();

            $this->command?->info('SUPER ADMIN CREATED');
            $this->command?->info("  Login e-mail: {$email}");
            $this->command?->info("  Password:     {$password}");
            $this->command?->info('  Save this password now – it is shown only once.');
        });
    }

    /** 16 characters with upper- and lower-case letters and numbers (matches the password rules). */
    public static function randomPassword(int $length = 16): string
    {
        $sets = ['ABCDEFGHJKLMNPQRSTUVWXYZ', 'abcdefghijkmnopqrstuvwxyz', '23456789'];
        $all = implode('', $sets);
        $chars = array_map(fn ($set) => $set[random_int(0, strlen($set) - 1)], $sets);
        while (count($chars) < $length) {
            $chars[] = $all[random_int(0, strlen($all) - 1)];
        }
        for ($i = count($chars) - 1; $i > 0; $i--) {   // shuffle with a secure random source
            $j = random_int(0, $i);
            [$chars[$i], $chars[$j]] = [$chars[$j], $chars[$i]];
        }

        return implode('', $chars);
    }
}

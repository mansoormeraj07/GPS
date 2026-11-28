<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Company;
use App\Models\Plan;
use App\Models\User;
use Database\Seeders\ProductionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/** The live-server seeder: no demo data, one Super Admin with a random password, safe to run twice. */
class ProductionSeederTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        putenv('SUPERADMIN_EMAIL');
        unset($_ENV['SUPERADMIN_EMAIL'], $_SERVER['SUPERADMIN_EMAIL']);
        parent::tearDown();
    }

    private function setEmail(string $email): void
    {
        putenv("SUPERADMIN_EMAIL={$email}");
        $_ENV['SUPERADMIN_EMAIL'] = $_SERVER['SUPERADMIN_EMAIL'] = $email;
    }

    public function test_creates_super_admin_plans_and_models_but_no_demo_data(): void
    {
        $this->setEmail('Owner@Heptix.ae');
        $this->seed(ProductionSeeder::class);

        $admin = User::where('email', 'owner@heptix.ae')->firstOrFail();
        $this->assertSame(Role::SuperAdmin, $admin->role);
        $this->assertNull($admin->company_id);
        $this->assertFalse(Hash::check('TrackPro2026', $admin->password));   // never the demo password
        $this->assertSame(1, User::count());
        $this->assertSame(0, Company::count());
        $this->assertSame(4, Plan::count());

        $this->seed(ProductionSeeder::class);   // second run changes nothing
        $this->assertSame(1, User::count());
        $this->assertSame(4, Plan::count());
        $this->assertSame($admin->password, $admin->fresh()->password);
    }

    public function test_refuses_to_run_without_an_email(): void
    {
        $this->setEmail('not-an-email');
        $this->expectException(\RuntimeException::class);
        $this->seed(ProductionSeeder::class);
    }

    public function test_random_password_meets_the_password_rules(): void
    {
        for ($i = 0; $i < 50; $i++) {
            $p = ProductionSeeder::randomPassword();
            $this->assertSame(16, strlen($p));
            $this->assertMatchesRegularExpression('/[A-Z]/', $p);
            $this->assertMatchesRegularExpression('/[a-z]/', $p);
            $this->assertMatchesRegularExpression('/[0-9]/', $p);
        }
    }
}

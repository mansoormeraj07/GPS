<?php

namespace Tests\Feature;

use App\Branding\Branding;
use App\Models\Company;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Branding: portal name, logo, colour (Super Admin) and company logos (Company Admin).
 * Run with:  php artisan test --filter=BrandingTest
 */
class BrandingTest extends TestCase
{
    use RefreshDatabase;

    private User $superAdmin;
    private Company $companyA;
    private Company $companyB;
    private User $adminA;
    private User $operatorA;
    private User $adminB;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        app(Branding::class)->flush();

        $this->superAdmin = User::factory()->superAdmin()->create();
        $this->companyA = Company::factory()->create(['name' => 'Company A', 'status' => 'active']);
        $this->companyB = Company::factory()->create(['name' => 'Company B', 'status' => 'active']);
        $this->adminA = User::factory()->for($this->companyA)->create();
        $this->operatorA = User::factory()->for($this->companyA)->operator()->create();
        $this->adminB = User::factory()->for($this->companyB)->create();
    }

    /** A real (tiny) PNG image, made without the GD extension. */
    private function png(string $name = 'logo.png'): UploadedFile
    {
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==');

        return UploadedFile::fake()->createWithContent($name, $png);
    }

    private function form(array $extra = []): array
    {
        return $extra + ['name' => 'Heptix GPS', 'color' => '#e11d48', 'tagline' => 'Track every truck', 'support_email' => 'help@heptix.ae', 'support_phone' => '+971 50 123 4567'];
    }

    public function test_defaults_are_used_when_nothing_is_saved(): void
    {
        $b = app(Branding::class);
        $this->assertSame('TrackPro GPS', $b->name());
        $this->assertSame(['TrackPro', 'GPS'], $b->nameParts());
        $this->assertSame('', $b->cssVariables());   // default colour: nothing to change
        $this->assertNull($b->logoUrl());

        $this->get('/login')->assertOk()->assertSee('TrackPro')->assertDontSee('--color-brand-500', false);
    }

    public function test_super_admin_can_change_name_colour_and_support_contact(): void
    {
        $this->actingAs($this->superAdmin)->get('/admin/branding')->assertOk()->assertSee('Save branding');

        $this->actingAs($this->superAdmin)->put('/admin/branding', $this->form())
            ->assertRedirect(route('admin.branding'))->assertSessionHasNoErrors();

        $this->assertDatabaseHas('settings', ['key' => 'brand.name', 'value' => 'Heptix GPS']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'branding.updated']);

        auth()->logout();
        $this->get('/login')->assertOk()
            ->assertSee('Heptix')
            ->assertSee('Track every truck')
            ->assertSee('help@heptix.ae')
            ->assertSee('--color-brand-500:#e11d48;', false)
            ->assertDontSee('Every vehicle. Every company.');

        $this->actingAs($this->adminA)->get('/app/dashboard')->assertOk()->assertSee('· Heptix GPS', false);
    }

    public function test_logo_and_favicon_upload_serve_and_remove(): void
    {
        $this->actingAs($this->superAdmin)->put('/admin/branding', $this->form(['logo' => $this->png(), 'favicon' => $this->png('icon.png')]))
            ->assertSessionHasNoErrors();

        $b = app(Branding::class);
        $b->flush();
        $logo = $b->get('logo');
        $this->assertMatchesRegularExpression('#^branding/logo-[a-z0-9]{24}\.png$#', $logo);   // random name
        Storage::disk('local')->assertExists($logo);

        // Public: the login page needs the logo
        auth()->logout();
        $this->get('/branding/logo')->assertOk()->assertHeader('Content-Type', 'image/png')->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->get('/branding/favicon')->assertOk();
        $this->get('/login')->assertSee('/branding/logo?v=', false);

        // Remove
        $this->actingAs($this->superAdmin)->put('/admin/branding', $this->form(['remove_logo' => 1]))->assertSessionHasNoErrors();
        Storage::disk('local')->assertMissing($logo);
        auth()->logout();
        $this->get('/branding/logo')->assertNotFound();
    }

    public function test_svg_and_bad_values_are_refused(): void
    {
        $svg = UploadedFile::fake()->createWithContent('logo.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>');
        $this->actingAs($this->superAdmin)->put('/admin/branding', $this->form(['logo' => $svg]))->assertSessionHasErrors('logo');

        // A script renamed to .png is not an image either
        $fake = UploadedFile::fake()->createWithContent('logo.png', '<?php echo "x";');
        $this->actingAs($this->superAdmin)->put('/admin/branding', $this->form(['logo' => $fake]))->assertSessionHasErrors('logo');

        $this->actingAs($this->superAdmin)->put('/admin/branding', $this->form(['color' => 'red;}body{display:none']))->assertSessionHasErrors('color');
        $this->actingAs($this->superAdmin)->put('/admin/branding', $this->form(['name' => '']))->assertSessionHasErrors('name');
        $this->actingAs($this->superAdmin)->put('/admin/branding', $this->form(['support_phone' => '<b>call</b>']))->assertSessionHasErrors('support_phone');

        $this->assertDatabaseMissing('settings', ['key' => 'brand.name']);   // nothing was saved
    }

    public function test_company_users_cannot_change_platform_branding(): void
    {
        $this->actingAs($this->adminA)->get('/admin/branding')->assertForbidden();
        $this->actingAs($this->adminA)->put('/admin/branding', $this->form())->assertForbidden();
        $this->assertDatabaseMissing('settings', ['key' => 'brand.name']);
    }

    public function test_company_admin_sets_own_logo_and_only_own_company_sees_it(): void
    {
        $this->actingAs($this->adminA)->get('/app/branding')->assertOk()->assertSee('Company logo');
        $this->actingAs($this->adminA)->put('/app/branding', ['logo' => $this->png()])
            ->assertRedirect(route('client.branding'))->assertSessionHasNoErrors();

        $path = $this->companyA->fresh()->logo_path;
        $this->assertNotNull($path);
        Storage::disk('local')->assertExists($path);

        // Users of company A (any role) see it
        $this->actingAs($this->operatorA)->get('/app/branding/logo')->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->actingAs($this->operatorA)->get('/app/dashboard')->assertSee('/app/branding/logo?v=', false)->assertSee('Powered by TrackPro GPS');

        // Company B: same address gives ITS OWN logo – it has none, so 404. Never company A's.
        $this->actingAs($this->adminB)->get('/app/branding/logo')->assertNotFound();
        $this->actingAs($this->adminB)->get('/app/dashboard')->assertDontSee('/app/branding/logo', false);

        // Not logged in: login page
        auth()->logout();
        $this->get('/app/branding/logo')->assertRedirect('/login');
    }

    public function test_only_company_admins_change_the_company_logo(): void
    {
        $this->actingAs($this->operatorA)->get('/app/branding')->assertForbidden();
        $this->actingAs($this->operatorA)->put('/app/branding', ['logo' => $this->png()])->assertForbidden();
        $this->assertNull($this->companyA->fresh()->logo_path);

        // The Super Admin is not a company user: sent to the admin area
        $this->actingAs($this->superAdmin)->get('/app/branding')->assertRedirect(route('admin.dashboard'));
    }

    public function test_company_logo_can_be_removed(): void
    {
        $this->actingAs($this->adminA)->put('/app/branding', ['logo' => $this->png()]);
        $path = $this->companyA->fresh()->logo_path;

        $this->actingAs($this->adminA)->put('/app/branding', ['remove_logo' => 1])->assertSessionHasNoErrors();
        $this->assertNull($this->companyA->fresh()->logo_path);
        Storage::disk('local')->assertMissing($path);
    }

    public function test_colour_shades(): void
    {
        $shades = Branding::shades('#ff0000');
        $this->assertSame('#ff0000', $shades[500]);
        $this->assertSame('#ffeded', $shades[50]);
        $this->assertSame('#e00000', $shades[600]);
        $this->assertSame(Branding::shades('#2f7bff'), Branding::shades('not-a-colour'));   // bad input = default
    }
}

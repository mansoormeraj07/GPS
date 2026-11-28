<?php

namespace Tests\Feature;

use App\Branding\Branding;
use App\Models\Company;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Installable app (PWA): manifest, service worker, install popup.
 * Run with:  php artisan test --filter=PwaTest
 */
class PwaTest extends TestCase
{
    use RefreshDatabase;

    public function test_manifest_makes_the_portal_installable(): void
    {
        $response = $this->get('/manifest.webmanifest')->assertOk();

        $this->assertStringStartsWith('application/manifest+json', $response->headers->get('Content-Type'));
        $response->assertJsonPath('name', 'TrackPro GPS')
            ->assertJsonPath('display', 'standalone')
            ->assertJsonPath('start_url', '/?source=pwa')
            ->assertJsonPath('scope', '/');

        $sizes = collect($response->json('icons'))->pluck('sizes')->all();
        $this->assertContains('192x192', $sizes);
        $this->assertContains('512x512', $sizes);
        $this->assertContains('maskable', collect($response->json('icons'))->pluck('purpose')->all());
    }

    public function test_manifest_uses_the_branding_name_and_colour(): void
    {
        app(Branding::class)->save(['name' => 'Heptix Fleet Tracker', 'color' => '#e11d48']);

        $this->get('/manifest.webmanifest')
            ->assertJsonPath('name', 'Heptix Fleet Tracker')
            ->assertJsonPath('short_name', 'Heptix Fleet')   // max 12 characters
            ->assertJsonPath('theme_color', '#c61a3f');
    }

    public function test_app_files_exist(): void
    {
        foreach (['sw.js', 'offline.html', 'pwa/icon-192.png', 'pwa/icon-512.png', 'pwa/icon-maskable-512.png', 'pwa/apple-touch-icon.png'] as $file) {
            $this->assertFileExists(public_path($file));
        }
        // The service worker must never store pages or data on the device
        $sw = file_get_contents(public_path('sw.js'));
        $this->assertStringContainsString("request.mode === 'navigate'", $sw);
        $this->assertStringNotContainsString('/api/', $sw);
    }

    public function test_pages_link_the_manifest_and_have_the_install_popup(): void
    {
        $this->get('/login')->assertOk()
            ->assertSee(route('pwa.manifest'), false)
            ->assertSee('id="install-app"', false)
            ->assertSee('apple-touch-icon', false);

        $user = User::factory()->for(Company::factory()->create(['status' => 'active']))->create();
        $this->actingAs($user)->get('/app/dashboard')->assertOk()
            ->assertSee(route('pwa.manifest'), false)
            ->assertSee('data-install-trigger', false);
    }
}

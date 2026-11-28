<?php

namespace App\Http\Controllers;

use App\Branding\Branding;
use Illuminate\Http\JsonResponse;

/**
 * Web app manifest (/manifest.webmanifest): makes the portal installable as an app
 * ("Install app" / "Add to Home Screen") on phones and computers.
 * Name and colour come from Settings → Branding.
 */
class ManifestController extends Controller
{
    public function __invoke(Branding $branding): JsonResponse
    {
        $name = $branding->name();
        $short = mb_strlen($name) <= 12 ? $name : $branding->nameParts()[0];
        $color = $branding->isDefaultColor() ? '#1d63f0' : Branding::shades((string) $branding->get('color'))[600];

        return response()->json([
            'id' => '/',
            'name' => $name,
            'short_name' => mb_substr($short, 0, 12),
            'description' => 'Live GPS tracking, trips, alerts and reports for your fleet.',
            'start_url' => '/?source=pwa',
            'scope' => '/',
            'display' => 'standalone',
            'orientation' => 'any',
            'background_color' => '#0a1a3f',
            'theme_color' => $color,
            'icons' => [
                ['src' => asset('pwa/icon-192.png'), 'sizes' => '192x192', 'type' => 'image/png', 'purpose' => 'any'],
                ['src' => asset('pwa/icon-512.png'), 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'any'],
                ['src' => asset('pwa/icon-maskable-512.png'), 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'maskable'],
            ],
            'shortcuts' => [
                ['name' => 'Live map', 'url' => '/app/live', 'icons' => [['src' => asset('pwa/icon-192.png'), 'sizes' => '192x192']]],
                ['name' => 'Alerts', 'url' => '/app/alerts', 'icons' => [['src' => asset('pwa/icon-192.png'), 'sizes' => '192x192']]],
            ],
        ], 200, [
            'Content-Type' => 'application/manifest+json',
            'Cache-Control' => 'public, max-age=3600',
        ], JSON_UNESCAPED_SLASHES);
    }
}

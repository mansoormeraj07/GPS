<?php

namespace App\Http\Controllers;

use App\Branding\Branding;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Sends the portal logo or favicon (public: the login page needs them).
 *   GET /branding/logo     GET /branding/favicon
 */
class BrandingAssetController extends Controller
{
    public function __invoke(string $type, Branding $branding): BinaryFileResponse
    {
        $abs = $branding->absolutePath($branding->get($type));
        abort_unless($abs, 404);

        // The address contains ?v=… which changes with every new upload, so browsers may keep it a week
        return response()->file($abs, self::headers($abs, 'public, max-age=604800'));
    }

    /** Safe headers for an uploaded image. */
    public static function headers(string $abs, string $cache): array
    {
        return [
            'Content-Type' => Branding::mimeFor($abs),
            'Cache-Control' => $cache,
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'; sandbox",
        ];
    }
}

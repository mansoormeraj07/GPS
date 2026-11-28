<?php

namespace App\Branding;

use App\Models\Company;
use App\Models\Setting;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

/**
 * Portal branding: name, logo, favicon, main colour, login text and support contact.
 *
 *  - Saved in the `settings` table (keys "brand.name", "brand.color" …), set by the Super Admin
 *    on Settings → Branding.
 *  - Kept in the cache, so pages do not ask the database every time. Saving clears the cache.
 *  - Uploaded images are stored PRIVATELY in storage/app/private/branding and sent by Laravel
 *    (routes /branding/logo, /branding/favicon, /app/branding/logo). Only PNG, JPG and WEBP
 *    are accepted – never SVG, because an SVG file can contain JavaScript.
 *  - If anything goes wrong (for example the table does not exist yet), the defaults are used,
 *    so a branding problem can never take the portal down.
 */
class Branding
{
    public const DEFAULTS = [
        'name' => 'TrackPro GPS',
        'tagline' => 'Every vehicle. Every company. One secure platform.',
        'color' => '#2f7bff',
        'logo' => null,
        'favicon' => null,
        'support_email' => null,
        'support_phone' => null,
    ];

    public const CACHE_KEY = 'trackpro.branding.v1';

    public const DIR = 'branding';

    /** Shades used by the design (Tailwind classes bg-brand-50 … bg-brand-700). */
    private const SHADES = [50 => 0.93, 100 => 0.86, 200 => 0.72, 500 => 0.0, 600 => -0.12, 700 => -0.28];

    private ?array $memo = null;

    /** All branding values (defaults filled in). */
    public function all(): array
    {
        if ($this->memo !== null) {
            return $this->memo;
        }

        try {
            $saved = Cache::rememberForever(self::CACHE_KEY, fn () => Setting::query()
                ->where('key', 'like', 'brand.%')
                ->pluck('value', 'key')
                ->mapWithKeys(fn ($value, $key) => [substr($key, 6) => $value])
                ->all());
        } catch (Throwable) {
            return self::DEFAULTS;   // not cached: try again on the next request
        }

        $values = self::DEFAULTS;
        foreach ($saved as $key => $value) {
            if (array_key_exists($key, $values) && $value !== null && $value !== '') {
                $values[$key] = $value;
            }
        }

        return $this->memo = $values;
    }

    public function get(string $key): mixed
    {
        return $this->all()[$key] ?? null;
    }

    public function name(): string
    {
        return (string) $this->get('name');
    }

    /**
     * The name split for the two-colour logo text: "TrackPro GPS" → ["TrackPro", "GPS"].
     * A one-word name has an empty second part.
     */
    public function nameParts(): array
    {
        $name = trim($this->name());
        $pos = strrpos($name, ' ');

        return $pos === false ? [$name, ''] : [substr($name, 0, $pos), substr($name, $pos + 1)];
    }

    /** Saves the given values (keys from DEFAULTS). null or '' = back to the default. */
    public function save(array $values): void
    {
        foreach ($values as $key => $value) {
            if (! array_key_exists($key, self::DEFAULTS)) {
                continue;
            }
            Setting::updateOrCreate(['key' => 'brand.'.$key], ['value' => $value === '' ? null : $value]);
        }
        $this->flush();
    }

    public function flush(): void
    {
        $this->memo = null;
        Cache::forget(self::CACHE_KEY);
    }

    public function isDefaultColor(): bool
    {
        return strtolower((string) $this->get('color')) === self::DEFAULTS['color'];
    }

    // ---------------------------------------------------------------- images

    public function logoUrl(): ?string
    {
        $path = $this->get('logo');

        return $path ? route('branding.asset', ['type' => 'logo', 'v' => substr(md5($path), 0, 10)]) : null;
    }

    public function faviconUrl(): string
    {
        $path = $this->get('favicon');

        return $path
            ? route('branding.asset', ['type' => 'favicon', 'v' => substr(md5($path), 0, 10)])
            : asset('favicon-trackpro.svg');
    }

    public function faviconType(): string
    {
        $path = $this->get('favicon');

        return $path ? self::mimeFor($path) : 'image/svg+xml';
    }

    /** Address of a company's own logo (only ever shown to that company's users). */
    public function companyLogoUrl(?Company $company): ?string
    {
        if (! $company?->logo_path) {
            return null;
        }

        return route('client.branding.logo', ['v' => substr(md5($company->logo_path), 0, 10)]);
    }

    /** Stores an uploaded image with a random name and returns its path. */
    public function storeUpload(UploadedFile $file, string $prefix): string
    {
        $ext = strtolower($file->extension());   // guessed from the file CONTENT, not its name
        if ($ext === 'jpeg') {
            $ext = 'jpg';
        }
        $name = $prefix.'-'.Str::lower(Str::random(24)).'.'.$ext;

        Storage::disk('local')->putFileAs(self::DIR, $file, $name);

        return self::DIR.'/'.$name;
    }

    public function deleteFile(?string $path): void
    {
        if ($this->isSafePath($path)) {
            Storage::disk('local')->delete($path);
        }
    }

    /** Full path on disk, or null if the file is missing or the path is not a branding file. */
    public function absolutePath(?string $path): ?string
    {
        if (! $this->isSafePath($path) || ! Storage::disk('local')->exists($path)) {
            return null;
        }

        return Storage::disk('local')->path($path);
    }

    /** The image as a data: address, for PDFs (dompdf cannot log in to fetch it). */
    public function dataUri(?string $path): ?string
    {
        $abs = $this->absolutePath($path);
        if (! $abs) {
            return null;
        }

        return 'data:'.self::mimeFor($abs).';base64,'.base64_encode((string) file_get_contents($abs));
    }

    private function isSafePath(?string $path): bool
    {
        return is_string($path)
            && preg_match('#^'.self::DIR.'/[a-z]+-[a-z0-9]{24}\.(png|jpg|webp)$#', $path) === 1;
    }

    public static function mimeFor(string $path): string
    {
        return match (strtolower(pathinfo($path, PATHINFO_EXTENSION))) {
            'png' => 'image/png',
            'jpg', 'jpeg' => 'image/jpeg',
            'webp' => 'image/webp',
            default => 'application/octet-stream',
        };
    }

    // ---------------------------------------------------------------- colours

    /**
     * CSS that replaces the design's blue with the chosen colour.
     * Empty when the default colour is used (nothing to change).
     */
    public function cssVariables(): string
    {
        if ($this->isDefaultColor()) {
            return '';
        }

        $css = '';
        foreach (self::shades((string) $this->get('color')) as $shade => $hex) {
            $css .= "--color-brand-{$shade}:{$hex};";
        }

        return ':root{'.$css.'}';
    }

    /** Light and dark shades of one colour: [50 => '#…', 100 => …, 700 => '#…']. */
    public static function shades(string $hex): array
    {
        if (! preg_match('/^#[0-9a-fA-F]{6}$/', $hex)) {
            $hex = self::DEFAULTS['color'];
        }
        [$r, $g, $b] = sscanf(strtolower($hex), '#%02x%02x%02x');

        $out = [];
        foreach (self::SHADES as $shade => $amount) {
            // amount > 0 = mix with white, < 0 = mix with black
            $mix = fn (int $c) => (int) round($amount >= 0 ? $c + (255 - $c) * $amount : $c * (1 + $amount));
            $out[$shade] = sprintf('#%02x%02x%02x', $mix($r), $mix($g), $mix($b));
        }

        return $out;
    }

    /** Main colour for PDFs (dark enough to read). */
    public function printColor(): string
    {
        return $this->isDefaultColor() ? '#1d63f0' : self::shades((string) $this->get('color'))[600];
    }
}

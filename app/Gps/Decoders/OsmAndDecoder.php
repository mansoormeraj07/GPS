<?php

namespace App\Gps\Decoders;

use App\Gps\Contracts\PayloadDecoder;
use App\Gps\InvalidPayload;
use App\Gps\NormalizedPosition;
use Illuminate\Support\Carbon;
use Throwable;

/**
 * OsmAnd protocol: simple HTTP query parameters, used by the free "Traccar Client"
 * phone app and many HTTP trackers. Example:
 *   ?id=860000000000001&lat=25.18&lon=55.27&timestamp=1793359200&speed=34.5&bearing=270&altitude=12&batt=87
 * Speed is in KNOTS (converted to km/h here).
 */
class OsmAndDecoder implements PayloadDecoder
{
    public function decode(array $payload): array
    {
        $id = $payload['id'] ?? $payload['deviceid'] ?? null;
        $lat = $payload['lat'] ?? $payload['latitude'] ?? null;
        $lon = $payload['lon'] ?? $payload['lng'] ?? $payload['longitude'] ?? null;

        // The Traccar Client app may also send one JSON "location" object
        if (isset($payload['location']['coords'])) {
            $id = $payload['device_id'] ?? $id;
            $lat = $payload['location']['coords']['latitude'] ?? null;
            $lon = $payload['location']['coords']['longitude'] ?? null;
        }

        if ($id === null || $lat === null || $lon === null) {
            throw new InvalidPayload('OsmAnd message needs id, lat and lon.');
        }

        $extra = array_filter([
            'battery' => isset($payload['batt']) ? (float) $payload['batt'] : null,
            'accuracy_m' => isset($payload['accuracy']) ? (float) $payload['accuracy'] : null,
        ], fn ($v) => $v !== null);

        return [new NormalizedPosition(
            imei: (string) $id,
            recordedAt: $this->time($payload['timestamp'] ?? null),
            latitude: (float) $lat,
            longitude: (float) $lon,
            speedKmh: round((float) ($payload['speed'] ?? 0) * NormalizedPosition::KNOTS_TO_KMH, 2),
            heading: isset($payload['bearing']) ? (int) round((float) $payload['bearing']) : null,
            altitudeM: isset($payload['altitude']) ? (int) round((float) $payload['altitude']) : null,
            ignition: isset($payload['ignition']) ? filter_var($payload['ignition'], FILTER_VALIDATE_BOOLEAN) : null,
            extra: $extra,
            protocol: 'osmand',
        )];
    }

    /** Accepts Unix seconds, Unix milliseconds or a date/time text. Missing = now. */
    private function time(mixed $value): Carbon
    {
        if ($value === null || $value === '') {
            return now()->utc();
        }

        try {
            if (is_numeric($value)) {
                $seconds = (float) $value > 100000000000 ? (float) $value / 1000 : (float) $value;

                return Carbon::createFromTimestampUTC((int) $seconds);
            }

            return Carbon::parse((string) $value)->utc();
        } catch (Throwable) {
            throw new InvalidPayload('timestamp is not valid.');
        }
    }
}

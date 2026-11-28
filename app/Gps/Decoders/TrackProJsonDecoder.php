<?php

namespace App\Gps\Decoders;

use App\Gps\Contracts\PayloadDecoder;
use App\Gps\InvalidPayload;
use App\Gps\NormalizedPosition;
use Illuminate\Support\Carbon;
use Throwable;

/**
 * TrackPro's own JSON format, for devices and integrations that can send HTTPS.
 *
 * One position:
 *   {"imei":"860000000000001","recorded_at":"2026-10-30T11:15:03Z","latitude":25.18,"longitude":55.27,
 *    "speed_kmh":64,"heading":270,"ignition":true,"satellites":11,"extra":{"battery":87}}
 * Several positions:
 *   {"positions":[ {...}, {...} ]}   (max 100)
 */
class TrackProJsonDecoder implements PayloadDecoder
{
    public function decode(array $payload): array
    {
        $items = isset($payload['positions']) && is_array($payload['positions']) ? $payload['positions'] : [$payload];

        if (count($items) === 0 || count($items) > 100) {
            throw new InvalidPayload('Send between 1 and 100 positions per request.');
        }

        return array_map(fn ($item) => $this->one(is_array($item) ? $item : []), array_values($items));
    }

    private function one(array $p): NormalizedPosition
    {
        foreach (['imei', 'recorded_at', 'latitude', 'longitude'] as $field) {
            if (! isset($p[$field]) || $p[$field] === '') {
                throw new InvalidPayload("Missing field: {$field}");
            }
        }

        try {
            $time = Carbon::parse($p['recorded_at'])->utc();
        } catch (Throwable) {
            throw new InvalidPayload('recorded_at is not a valid date/time.');
        }

        return new NormalizedPosition(
            imei: (string) $p['imei'],
            recordedAt: $time,
            latitude: (float) $p['latitude'],
            longitude: (float) $p['longitude'],
            speedKmh: (float) ($p['speed_kmh'] ?? 0),
            heading: isset($p['heading']) ? (int) $p['heading'] : null,
            altitudeM: isset($p['altitude_m']) ? (int) $p['altitude_m'] : null,
            satellites: isset($p['satellites']) ? (int) $p['satellites'] : null,
            ignition: isset($p['ignition']) ? filter_var($p['ignition'], FILTER_VALIDATE_BOOLEAN) : null,
            extra: is_array($p['extra'] ?? null) ? $p['extra'] : [],
            protocol: 'trackpro_json',
        );
    }
}

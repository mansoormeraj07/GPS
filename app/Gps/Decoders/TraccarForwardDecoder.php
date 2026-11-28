<?php

namespace App\Gps\Decoders;

use App\Gps\Contracts\PayloadDecoder;
use App\Gps\InvalidPayload;
use App\Gps\NormalizedPosition;
use Illuminate\Support\Carbon;
use Throwable;

/**
 * Positions forwarded by a Traccar server (forward.type = json).
 * Traccar has already decoded the device's own protocol (Teltonika, GT06, Queclink ...),
 * so ONE decoder here covers every brand that Traccar supports.
 *
 * Traccar sends: {"position": {...}, "device": {"uniqueId": "<IMEI>", ...}}
 *   position.fixTime   – time of the GPS fix
 *   position.speed     – KNOTS (converted to km/h here)
 *   position.course    – heading in degrees
 *   position.attributes.ignition / sat / batteryLevel / totalDistance ...
 */
class TraccarForwardDecoder implements PayloadDecoder
{
    public function decode(array $payload): array
    {
        $position = $payload['position'] ?? null;
        $device = $payload['device'] ?? null;

        if (! is_array($position) || ! is_array($device) || empty($device['uniqueId'])) {
            throw new InvalidPayload('Traccar message needs "position" and "device.uniqueId".');
        }
        if (! isset($position['latitude'], $position['longitude'])) {
            throw new InvalidPayload('Traccar position has no coordinates.');
        }

        try {
            $time = Carbon::parse($position['fixTime'] ?? $position['deviceTime'] ?? $position['serverTime'] ?? 'now')->utc();
        } catch (Throwable) {
            throw new InvalidPayload('Traccar position time is not valid.');
        }

        $attributes = is_array($position['attributes'] ?? null) ? $position['attributes'] : [];

        $extra = array_filter([
            'traccar_protocol' => $position['protocol'] ?? null,
            'valid_fix' => $position['valid'] ?? null,
            'battery' => $attributes['batteryLevel'] ?? $attributes['battery'] ?? null,
            'power_v' => $attributes['power'] ?? null,
            'odometer_m' => $attributes['totalDistance'] ?? $attributes['odometer'] ?? null,
            'motion' => $attributes['motion'] ?? null,
            'alarm' => $attributes['alarm'] ?? null,
        ], fn ($v) => $v !== null);

        return [new NormalizedPosition(
            imei: (string) $device['uniqueId'],
            recordedAt: $time,
            latitude: (float) $position['latitude'],
            longitude: (float) $position['longitude'],
            speedKmh: round((float) ($position['speed'] ?? 0) * NormalizedPosition::KNOTS_TO_KMH, 2),
            heading: isset($position['course']) ? (int) round((float) $position['course']) : null,
            altitudeM: isset($position['altitude']) ? (int) round((float) $position['altitude']) : null,
            satellites: isset($attributes['sat']) ? (int) $attributes['sat'] : null,
            ignition: array_key_exists('ignition', $attributes) ? (bool) $attributes['ignition'] : null,
            extra: $extra,
            protocol: (string) ($position['protocol'] ?? 'traccar'),
        )];
    }
}

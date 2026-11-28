<?php

namespace App\Http\Controllers\Ingest;

use App\Gps\Decoders\OsmAndDecoder;
use App\Gps\Decoders\TraccarForwardDecoder;
use App\Gps\Decoders\TrackProJsonDecoder;
use App\Gps\InvalidPayload;
use App\Gps\PositionIngestor;
use App\Http\Controllers\Controller;
use App\Models\GpsDevice;
use App\Models\IngestRejection;
use App\Support\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * GPS DATA ENTRY POINTS (no user login – devices and gateways prove who they are with secret tokens).
 *
 *  POST /api/ingest/v1/positions          TrackPro JSON      Authorization: Bearer <DEVICE token>
 *  GET|POST /api/ingest/v1/osmand/{token} OsmAnd / Traccar Client app (token in the address)
 *  POST /api/ingest/v1/traccar            Traccar gateway    Bearer <TRACCAR_FORWARD_TOKEN> or ?token=<TRACCAR_FORWARD_TOKEN>
 *  GET  /api/ingest/v1/ping               Check a device token works
 *
 * The company is NEVER taken from the message: PositionIngestor uses the device's current assignment.
 */
class IngestController extends Controller
{
    public function __construct(private PositionIngestor $ingestor, private TenantContext $tenant) {}

    public function trackpro(Request $request, TrackProJsonDecoder $decoder): JsonResponse
    {
        $device = $this->deviceFromToken($request->bearerToken());
        if (! $device) {
            return $this->unauthorized();
        }

        return $this->handle($request, fn () => $decoder->decode($request->json()->all()), $device);
    }

    public function osmand(Request $request, string $token, OsmAndDecoder $decoder): JsonResponse
    {
        $device = $this->deviceFromToken($token);
        if (! $device) {
            return $this->unauthorized();
        }

        $payload = $request->isJson() ? $request->json()->all() : $request->all();

        return $this->handle($request, fn () => $decoder->decode($payload), $device);
    }

    public function traccar(Request $request, TraccarForwardDecoder $decoder): JsonResponse
    {
        // The gateway token may come as "Authorization: Bearer ..." or as ?token=... in forward.url
        $expected = (string) config('trackpro.ingest.traccar_token');
        $given = (string) ($request->bearerToken() ?: $request->query('token'));
        if ($expected === '' || strlen($expected) < 20 || ! hash_equals($expected, $given)) {
            return $this->unauthorized();
        }

        // A gateway may send positions for ANY registered device, so no single device is fixed here
        return $this->handle($request, fn () => $decoder->decode($request->json()->all()), null);
    }

    public function ping(Request $request): JsonResponse
    {
        $device = $this->deviceFromToken($request->bearerToken());
        if (! $device) {
            return $this->unauthorized();
        }

        return response()->json([
            'ok' => true,
            'imei' => $device->imei,
            'assigned_to_company' => $device->company_id !== null,
            'installed_in_vehicle' => $device->vehicle_id !== null,
        ]);
    }

    private function handle(Request $request, callable $decode, ?GpsDevice $device): JsonResponse
    {
        try {
            $positions = $decode();
        } catch (InvalidPayload $e) {
            IngestRejection::create([
                'imei' => $device?->imei,
                'reason' => 'invalid_payload',
                'payload' => ['error' => $e->getMessage()],
                'ip_address' => $request->ip(),
                'received_at' => now(),
            ]);

            return response()->json(['error' => ['code' => 'invalid_payload', 'message' => $e->getMessage()]], 422);
        }

        $summary = $this->ingestor->ingestMany($positions, 'device', $device, $request->ip());

        // 200 even when some positions were refused, so gateways do not resend them forever
        return response()->json($summary);
    }

    private function deviceFromToken(?string $token): ?GpsDevice
    {
        if (! $token || strlen($token) < 20) {
            return null;
        }

        return $this->tenant->runAsPlatform(
            fn () => GpsDevice::where('ingest_token_hash', hash('sha256', $token))
                ->whereNotIn('status', ['retired'])
                ->first()
        );
    }

    private function unauthorized(): JsonResponse
    {
        return response()->json(['error' => ['code' => 'invalid_token', 'message' => 'Unknown or missing device/gateway token.']], 401);
    }
}

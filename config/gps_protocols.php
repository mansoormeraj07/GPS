<?php

/*
|--------------------------------------------------------------------------
| GPS protocols supported by TrackPro GPS
|--------------------------------------------------------------------------
| Every GPS manufacturer speaks its own "language" (protocol). TrackPro never
| decodes those binary languages itself. Instead each protocol says which
| ROUTE its data takes to reach TrackPro:
|
|   'route' => 'direct'   The device (or phone app) sends HTTP(S) straight to
|                         TrackPro. Works on cPanel shared hosting.
|   'route' => 'traccar'  The device needs a TCP/UDP port. It connects to a
|                         Traccar server on a small VPS, which decodes the
|                         protocol and forwards each position to TrackPro
|                         (POST /api/ingest/v1/traccar).
|   'route' => 'internal' Generated inside TrackPro (the demo simulator).
|
| 'decoder' is the class that turns that route's message into TrackPro's
| standard position format (App\Gps\NormalizedPosition).
|
| 'traccar_port' is Traccar's default port for that protocol. Always confirm
| it on https://www.traccar.org/devices/ for the exact device model.
|
| To support a new brand: add an entry here, then add the model on
| Super Admin → GPS Devices → Device models. No other code changes are needed
| for 'traccar' protocols.
*/

use App\Gps\Decoders\OsmAndDecoder;
use App\Gps\Decoders\TraccarForwardDecoder;
use App\Gps\Decoders\TrackProJsonDecoder;

return [

    'simulator' => [
        'label' => 'TrackPro simulator (demo)',
        'route' => 'internal',
        'transport' => 'internal',
        'decoder' => null,
        'traccar_port' => null,
        'examples' => 'Demo devices created by the seeder',
    ],

    'trackpro_json' => [
        'label' => 'TrackPro JSON (HTTP)',
        'route' => 'direct',
        'transport' => 'https',
        'decoder' => TrackProJsonDecoder::class,
        'traccar_port' => null,
        'examples' => 'Custom devices, IoT gateways, your own integrations',
    ],

    'osmand' => [
        'label' => 'OsmAnd (HTTP)',
        'route' => 'direct',
        'transport' => 'https',
        'decoder' => OsmAndDecoder::class,
        'traccar_port' => 5055,
        'examples' => 'Traccar Client phone app (Android / iPhone), many HTTP trackers',
    ],

    'teltonika' => [
        'label' => 'Teltonika (Codec 8 / 8E)',
        'route' => 'traccar',
        'transport' => 'tcp',
        'decoder' => TraccarForwardDecoder::class,
        'traccar_port' => 5027,
        'examples' => 'Teltonika FMB920, FMB120, FMC130, FMB003',
    ],

    'gt06' => [
        'label' => 'GT06 (Concox / Jimi)',
        'route' => 'traccar',
        'transport' => 'tcp',
        'decoder' => TraccarForwardDecoder::class,
        'traccar_port' => 5023,
        'examples' => 'Concox GT06N, JM-VL01, many low-cost trackers',
    ],

    'gl200' => [
        'label' => 'Queclink (GL200 family)',
        'route' => 'traccar',
        'transport' => 'tcp',
        'decoder' => TraccarForwardDecoder::class,
        'traccar_port' => 5004,
        'examples' => 'Queclink GV58LAU, GV300, GL300',
    ],

    'gps103' => [
        'label' => 'GPS103 / TK103 (Coban)',
        'route' => 'traccar',
        'transport' => 'tcp',
        'decoder' => TraccarForwardDecoder::class,
        'traccar_port' => 5001,
        'examples' => 'Coban TK103, GPS103',
    ],

    'h02' => [
        'label' => 'H02 (Sinotrack and others)',
        'route' => 'traccar',
        'transport' => 'tcp',
        'decoder' => TraccarForwardDecoder::class,
        'traccar_port' => 5013,
        'examples' => 'Sinotrack ST-901, many H02 trackers',
    ],

    'meitrack' => [
        'label' => 'Meitrack',
        'route' => 'traccar',
        'transport' => 'tcp',
        'decoder' => TraccarForwardDecoder::class,
        'traccar_port' => 5020,
        'examples' => 'Meitrack T366, T333',
    ],

    'ruptela' => [
        'label' => 'Ruptela',
        'route' => 'traccar',
        'transport' => 'tcp',
        'decoder' => TraccarForwardDecoder::class,
        'traccar_port' => 5046,
        'examples' => 'Ruptela FM-Eco4, Trace5',
    ],
];

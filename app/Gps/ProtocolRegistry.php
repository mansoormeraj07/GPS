<?php

namespace App\Gps;

use App\Gps\Contracts\PayloadDecoder;
use InvalidArgumentException;

/** Reads config/gps_protocols.php: which protocols exist and how their data reaches TrackPro. */
class ProtocolRegistry
{
    public function all(): array
    {
        return config('gps_protocols', []);
    }

    public function has(string $key): bool
    {
        return array_key_exists($key, $this->all());
    }

    public function get(string $key): array
    {
        return $this->all()[$key] ?? [
            'label' => $key, 'route' => 'traccar', 'transport' => 'tcp',
            'decoder' => null, 'traccar_port' => null, 'examples' => '',
        ];
    }

    /** ['teltonika' => 'Teltonika (Codec 8 / 8E)', ...] for select boxes */
    public function options(): array
    {
        return array_map(fn ($p) => $p['label'], $this->all());
    }

    public function decoder(string $class): PayloadDecoder
    {
        $decoder = app($class);
        if (! $decoder instanceof PayloadDecoder) {
            throw new InvalidArgumentException("{$class} is not a PayloadDecoder.");
        }

        return $decoder;
    }
}

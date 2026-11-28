<?php

namespace App\Gps\Contracts;

use App\Gps\NormalizedPosition;

/**
 * A decoder turns the data of ONE way of sending positions (one "route"/format)
 * into TrackPro's standard NormalizedPosition objects.
 *
 * Decoders never touch the database and never decide which company a device
 * belongs to. They only translate.
 */
interface PayloadDecoder
{
    /**
     * @param  array  $payload  The request data (JSON body or query/form fields)
     * @return NormalizedPosition[]
     *
     * @throws \App\Gps\InvalidPayload when the message cannot be understood
     */
    public function decode(array $payload): array;
}

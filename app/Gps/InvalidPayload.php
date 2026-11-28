<?php

namespace App\Gps;

use RuntimeException;

/** Thrown by a decoder when a message cannot be understood. */
class InvalidPayload extends RuntimeException {}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A GPS message that could not be stored (unknown IMEI, device in stock, invalid values). Platform data. */
class IngestRejection extends Model
{
    public $timestamps = false;

    protected $fillable = ['imei', 'protocol', 'reason', 'payload', 'ip_address', 'received_at'];

    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'received_at' => 'datetime',
        ];
    }
}

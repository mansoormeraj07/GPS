<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * One platform-wide setting (key => value). Only the Super Admin changes these.
 * Read them through App\Branding\Branding, which caches them.
 */
class Setting extends Model
{
    protected $fillable = ['key', 'value'];
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class BookingSetting extends Model
{
    protected $guarded = ['id'];

    public static function lockCurrent(): self
    {
        // SQLite ignores FOR UPDATE. Acquire its writer lock before any reads
        // so competing transactions cannot both retain an outdated snapshot.
        if (DB::connection()->getDriverName() === 'sqlite') {
            DB::table('booking_settings')->where('id', 1)
                ->update(['annual_capacity' => DB::raw('annual_capacity')]);
        }

        return static::whereKey(1)->lockForUpdate()->firstOrFail();
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CommunicationEvent extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['data' => 'array', 'cancelled' => 'boolean'];

    public function enquiry()
    {
        return $this->belongsTo(Enquiry::class);
    }

    public function calendarEntry()
    {
        return $this->belongsTo(CalendarEntry::class);
    }
}

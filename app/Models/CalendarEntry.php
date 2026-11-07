<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CalendarEntry extends Model
{
    public const STATUSES = ['available', 'tentative', 'confirmed', 'blocked'];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['date' => 'date', 'communication_version' => 'integer'];
    }

    public function enquiry()
    {
        return $this->belongsTo(Enquiry::class);
    }
}

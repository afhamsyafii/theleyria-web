<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Enquiry extends Model
{
    public const STATUSES = ['new', 'contacted', 'in_discussion', 'quotation_sent', 'confirmed', 'declined', 'closed'];

    public function notes()
    {
        return $this->hasMany(EnquiryNote::class);
    }

    public function assignee()
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function booking()
    {
        return $this->hasOne(CalendarEntry::class);
    }

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['event_date' => 'date', 'consented_at' => 'datetime', 'follow_up_date' => 'date'];
    }
}

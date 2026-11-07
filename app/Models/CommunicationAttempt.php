<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CommunicationAttempt extends Model
{
    protected $guarded = ['id'];

    public $timestamps = false;

    protected $casts = ['started_at' => 'datetime', 'ended_at' => 'datetime'];

    protected $hidden = ['token'];
}

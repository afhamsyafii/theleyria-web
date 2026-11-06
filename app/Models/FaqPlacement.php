<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FaqPlacement extends Model
{
    public $timestamps = false;

    protected $guarded = ['id'];

    public function offering()
    {
        return $this->belongsTo(Offering::class);
    }
}

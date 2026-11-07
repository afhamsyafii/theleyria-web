<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SiteSetting extends Model
{
    protected $guarded = ['id'];

    protected $hidden = ['updated_by'];

    protected $casts = ['data' => 'array', 'version' => 'integer'];

    public function assets()
    {
        return $this->hasMany(SiteAsset::class);
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SiteAsset extends Model
{
    protected $guarded = ['id'];

    public $timestamps = false;

    public function media()
    {
        return $this->belongsTo(MediaAsset::class, 'media_asset_id');
    }

    public function revision()
    {
        return $this->belongsTo(ContentRevision::class, 'content_revision_id');
    }
}

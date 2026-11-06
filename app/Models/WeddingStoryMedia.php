<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WeddingStoryMedia extends Model
{
    protected $table = 'wedding_story_media';

    public $timestamps = false;

    protected $guarded = ['id'];

    public function media()
    {
        return $this->belongsTo(MediaAsset::class, 'media_asset_id');
    }
}

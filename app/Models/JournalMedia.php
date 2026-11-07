<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class JournalMedia extends Model
{
    protected $table = 'journal_media';

    public $timestamps = false;

    protected $guarded = ['id'];

    public function media()
    {
        return $this->belongsTo(MediaAsset::class, 'media_asset_id');
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ContentPage extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['version' => 'integer'];

    public function revisions()
    {
        return $this->hasMany(ContentRevision::class)->orderByDesc('number');
    }

    public function publishedRevision()
    {
        return $this->belongsTo(ContentRevision::class, 'published_revision_id');
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EmailTemplate extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['enabled' => 'boolean', 'version' => 'integer'];

    public function revisions()
    {
        return $this->hasMany(EmailTemplateRevision::class)->orderByDesc('number');
    }

    public function publishedRevision()
    {
        return $this->belongsTo(EmailTemplateRevision::class, 'published_revision_id');
    }
}

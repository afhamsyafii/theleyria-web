<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ContentRevision extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['data' => 'array', 'schema_version' => 'integer', 'number' => 'integer', 'effective_date' => 'date', 'approved_at' => 'datetime'];

    protected $hidden = ['created_by', 'approved_by'];

    protected static function booted(): void
    {
        static::updating(function ($revision) {
            if ($revision->isDirty(['data', 'content_page_id', 'number', 'schema_version', 'effective_date', 'created_by'])) {
                throw new \LogicException('Saved revision content is immutable. Create a new draft instead.');
            }
        });
        static::deleting(fn () => throw new \LogicException('Revision history must be retained.'));
    }

    public function page()
    {
        return $this->belongsTo(ContentPage::class, 'content_page_id');
    }

    public function assets()
    {
        return $this->hasMany(SiteAsset::class);
    }
}

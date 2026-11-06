<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PortfolioCollection extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['featured' => 'boolean', 'show_date' => 'boolean', 'show_location' => 'boolean', 'show_venue' => 'boolean', 'published_at' => 'datetime', 'event_date' => 'date'];
    }

    public function category()
    {
        return $this->belongsTo(PortfolioCategory::class);
    }

    public function cover()
    {
        return $this->belongsTo(MediaAsset::class, 'cover_id');
    }

    public function socialImage()
    {
        return $this->belongsTo(MediaAsset::class, 'social_image_id');
    }

    public function images()
    {
        return $this->hasMany(PortfolioImage::class)->orderBy('position');
    }

    public function mediaReferences()
    {
        return $this->hasMany(MediaReference::class, 'owner_id')->where('owner_type', 'portfolio');
    }

    public function scopeVisible($query)
    {
        $approved = fn ($q) => $q->where('client_approved', true)->where('alt_text', '!=', '');

        return $query->where('status', 'published')->whereNotNull('published_at')->where('published_at', '<=', now())
            ->whereHas('category', fn ($q) => $q->where('active', true))->whereHas('cover', $approved)
            ->where(fn ($q) => $q->whereNull('social_image_id')->orWhereHas('socialImage', $approved))
            ->whereHas('images')->whereDoesntHave('images', fn ($q) => $q->whereDoesntHave('media', $approved));
    }

    public function scopeEditorialOrder($query)
    {
        return $query->orderByDesc('featured')->orderBy('display_order')->orderBy('id');
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Testimonial extends Model
{
    public const PUBLIC_FLAGS = ['show_client_name', 'show_partner_name', 'show_event_type', 'show_event_date', 'show_location', 'show_client_photo', 'show_cover_photo'];

    protected $guarded = ['id'];

    protected $hidden = ['consent_status', 'consent_recorded_at', 'consent_reference', 'internal_notes', 'created_by', 'updated_by'];

    protected function casts(): array
    {
        return ['version' => 'integer', 'event_date' => 'date', 'consent_recorded_at' => 'datetime', 'published_at' => 'datetime', 'rating' => 'integer', 'featured' => 'boolean', 'content_approved' => 'boolean', ...array_fill_keys(self::PUBLIC_FLAGS, 'boolean')];
    }

    public function clientPhoto()
    {
        return $this->belongsTo(MediaAsset::class, 'client_photo_id');
    }

    public function cover()
    {
        return $this->belongsTo(MediaAsset::class, 'cover_id');
    }

    public function mediaAttachments()
    {
        return $this->hasMany(TestimonialMedia::class);
    }

    public function mediaReferences()
    {
        return $this->hasMany(MediaReference::class);
    }

    public function portfolio()
    {
        return $this->belongsTo(PortfolioCollection::class, 'portfolio_collection_id');
    }

    public function story()
    {
        return $this->belongsTo(WeddingStory::class, 'wedding_story_id');
    }

    public function service()
    {
        return $this->belongsTo(Offering::class, 'service_id')->where('kind', 'service');
    }

    public function package()
    {
        return $this->belongsTo(Offering::class, 'package_id')->where('kind', 'package');
    }

    public function scopeVisible($q)
    {
        $approved = fn ($q) => $q->where('client_approved', true)->where('alt_text', '!=', '');

        return $q->whereIn('status', ['published', 'scheduled'])->where('content_approved', true)->where('consent_status', 'granted')->whereNotNull('consent_recorded_at')->where('consent_recorded_at', '<=', now())->whereNotNull('consent_reference')->where('consent_reference', '!=', '')->whereNotNull('published_at')->where('published_at', '<=', now())
            ->where(fn ($q) => $q->whereNull('client_photo_id')->orWhereHas('clientPhoto', $approved))->where(fn ($q) => $q->whereNull('cover_id')->orWhereHas('cover', $approved));
    }

    public function scopeEditorialOrder($q)
    {
        return $q->orderByDesc('featured')->orderBy('display_order')->orderBy('id');
    }

    public function scopeWithPublicRelations($q)
    {
        return $q->with(['clientPhoto', 'cover', 'portfolio' => fn ($q) => $q->visible(), 'story' => fn ($q) => $q->visible(), 'service' => fn ($q) => $q->visible(), 'package' => fn ($q) => $q->visible()]);
    }
}

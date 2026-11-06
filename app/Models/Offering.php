<?php

namespace App\Models;

use App\Services\OfferingPrice;
use Illuminate\Database\Eloquent\Model;

class Offering extends Model
{
    public const KINDS = ['service', 'package'];

    public const FEATURE_GROUPS = ['features', 'inclusions', 'deliverables', 'exclusions'];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['base_price' => 'decimal:2', 'featured' => 'boolean', 'most_popular' => 'boolean', 'content_approved' => 'boolean', 'published_at' => 'datetime'];
    }

    public function category()
    {
        return $this->belongsTo(OfferingCategory::class, 'category_id');
    }

    public function cover()
    {
        return $this->belongsTo(MediaAsset::class, 'cover_id');
    }

    public function images()
    {
        return $this->hasMany(OfferingImage::class)->orderBy('position');
    }

    public function features()
    {
        return $this->hasMany(OfferingFeature::class)->orderBy('position');
    }

    public function mediaReferences()
    {
        return $this->hasMany(MediaReference::class);
    }

    public function addons()
    {
        return $this->belongsToMany(PackageAddon::class, 'offering_addons');
    }

    public function services()
    {
        return $this->belongsToMany(self::class, 'offering_services', 'package_id', 'service_id')->where('kind', 'service');
    }

    public function packages()
    {
        return $this->belongsToMany(self::class, 'offering_services', 'service_id', 'package_id')->where('kind', 'package');
    }

    public function portfolios()
    {
        return $this->belongsToMany(PortfolioCollection::class, 'offering_portfolios', 'offering_id', 'portfolio_id');
    }

    public function stories()
    {
        return $this->belongsToMany(WeddingStory::class, 'offering_stories', 'offering_id', 'story_id');
    }

    public function faqs()
    {
        return $this->belongsToMany(Faq::class, 'faq_placements');
    }

    public function scopeVisible($query)
    {
        $approved = fn ($q) => $q->where('client_approved', true)->where('alt_text', '!=', '');

        return $query->whereIn('kind', self::KINDS)->whereIn('status', ['published', 'scheduled'])->where('content_approved', true)
            ->whereNotNull('published_at')->where('published_at', '<=', now())
            ->whereHas('category', fn ($q) => $q->where('active', true)->whereColumn('offering_categories.kind', 'offerings.kind'))
            ->whereHas('cover', $approved)->whereDoesntHave('images', fn ($q) => $q->whereDoesntHave('media', $approved));
    }

    public function scopeEditorialOrder($query)
    {
        return $query->orderByDesc('featured')->orderBy('display_order')->orderBy('id');
    }

    public function publicUrl(): string
    {
        return route($this->kind.'s.show', $this->slug);
    }

    public function priceLabel(): ?string
    {
        return OfferingPrice::label($this->price_mode, $this->base_price, $this->currency);
    }

    public function items(string $group)
    {
        return $this->features->where('group', $group)->pluck('label')->values();
    }
}

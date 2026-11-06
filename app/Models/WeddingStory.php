<?php

namespace App\Models;

use App\Services\StoryBlockSchema;
use Illuminate\Database\Eloquent\Model;

class WeddingStory extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['show_couple' => 'boolean', 'show_venue' => 'boolean', 'show_location' => 'boolean', 'show_date' => 'boolean', 'content_approved' => 'boolean', 'featured' => 'boolean', 'event_date' => 'date', 'published_at' => 'datetime'];
    }

    public function category()
    {
        return $this->belongsTo(WeddingStoryCategory::class, 'category_id');
    }

    public function cover()
    {
        return $this->belongsTo(MediaAsset::class, 'cover_id');
    }

    public function socialImage()
    {
        return $this->belongsTo(MediaAsset::class, 'social_image_id');
    }

    public function author()
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function portfolio()
    {
        return $this->belongsTo(PortfolioCollection::class, 'portfolio_collection_id');
    }

    public function blocks()
    {
        return $this->hasMany(WeddingStoryBlock::class)->orderBy('position');
    }

    public function attachments()
    {
        return $this->hasMany(WeddingStoryMedia::class);
    }

    public function mediaReferences()
    {
        return $this->hasMany(MediaReference::class, 'owner_id')->where('owner_type', 'story');
    }

    public function scopeVisible($query)
    {
        $approved = fn ($q) => $q->where('client_approved', true)->where('alt_text', '!=', '');

        return $query->whereIn('status', ['published', 'scheduled'])->where('content_approved', true)->whereNotNull('published_at')->where('published_at', '<=', now())->whereHas('category', fn ($q) => $q->where('active', true))
            ->whereHas('cover', $approved)->where(fn ($q) => $q->whereNull('social_image_id')->orWhereHas('socialImage', $approved))->whereHas('blocks')
            ->whereDoesntHave('blocks', fn ($q) => $q->where('schema_version', '!=', 1)->orWhereNotIn('type', StoryBlockSchema::TYPES))
            ->whereDoesntHave('attachments', fn ($q) => $q->whereDoesntHave('media', $approved));
    }

    public function scopeEditorialOrder($query)
    {
        return $query->orderByDesc('featured')->orderBy('display_order')->orderBy('id');
    }

    public function safeMetadata(string $text): string
    {
        $hidden = [];
        foreach (['couple' => 'couple_names', 'venue' => 'venue', 'location' => 'location'] as $flag => $field) {
            if (! $this->{'show_'.$flag} && $this->$field) {
                $hidden[] = $this->$field;
            }
        }
        if (! $this->show_date && $this->event_date) {
            $hidden[] = $this->event_date->format('Y-m-d');
            $hidden[] = $this->event_date->format('d F Y');
        }
        foreach ($hidden as $value) {
            $text = preg_replace('/'.preg_quote($value, '/').'/iu', 'Private details', $text);
        }

        return $text;
    }
}

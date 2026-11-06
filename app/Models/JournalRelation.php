<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class JournalRelation extends Model
{
    public $timestamps = false;

    protected $guarded = ['id'];

    public function offering()
    {
        return $this->belongsTo(Offering::class);
    }

    public function portfolio()
    {
        return $this->belongsTo(PortfolioCollection::class, 'portfolio_collection_id');
    }

    public function story()
    {
        return $this->belongsTo(WeddingStory::class, 'wedding_story_id');
    }

    public function article()
    {
        return $this->belongsTo(JournalArticle::class, 'related_article_id');
    }

    public function scopeWithVisibleTargets($q)
    {
        return $q->with(['offering' => fn ($q) => $q->visible()->with(['category', 'cover']), 'portfolio' => fn ($q) => $q->visible()->with(['category', 'cover']), 'story' => fn ($q) => $q->visible()->with(['category', 'cover']), 'article' => fn ($q) => $q->visible()->with(['category', 'cover'])]);
    }

    public function target(): ?Model
    {
        return match ($this->kind) {
            'service','package' => $this->offering?->kind === $this->kind ? $this->offering : null,'portfolio' => $this->portfolio,'story' => $this->story,'article' => $this->article,default => null
        };
    }

    public function targetUrl(): ?string
    {
        $target = $this->target();
        if (! $target) {
            return null;
        }

        return match ($this->kind) {
            'portfolio' => route('portfolio.show', $target->slug),'story' => route('stories.show', $target->slug),default => $target->publicUrl()
        };
    }
}

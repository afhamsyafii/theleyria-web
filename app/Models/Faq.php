<?php

namespace App\Models;

use App\Services\FaqAnswer;
use Illuminate\Database\Eloquent\Model;

class Faq extends Model
{
    protected $guarded = ['id', 'public_key'];

    protected function casts(): array
    {
        return ['answer_version' => 'integer', 'version' => 'integer', 'active' => 'boolean', 'featured' => 'boolean', 'content_approved' => 'boolean', 'published_at' => 'datetime'];
    }

    public function category()
    {
        return $this->belongsTo(FaqCategory::class, 'category_id');
    }

    public function placements()
    {
        return $this->hasMany(FaqPlacement::class);
    }

    public function offerings()
    {
        return $this->belongsToMany(Offering::class, 'faq_placements');
    }

    public function scopeVisible($q)
    {
        return $q->whereIn('status', ['published', 'scheduled'])->where('active', true)->where('content_approved', true)->where('answer_version', 1)->whereNotNull('published_at')->where('published_at', '<=', now())->whereHas('category', fn ($q) => $q->where('active', true))
            ->whereDoesntHave('placements', fn ($q) => $q->whereNull('offering_id')->orWhereDoesntHave('offering', fn ($q) => $q->visible()));
    }

    public function scopeEditorialOrder($q)
    {
        return $q->orderByDesc('featured')->orderBy('display_order')->orderBy('id');
    }

    public function answerHtml(): string
    {
        return app(FaqAnswer::class)->render($this->answer);
    }
}

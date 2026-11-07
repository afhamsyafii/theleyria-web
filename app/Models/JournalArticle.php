<?php

namespace App\Models;

use App\Services\JournalBlockSchema;
use Illuminate\Database\Eloquent\Model;

class JournalArticle extends Model
{
    protected $guarded = ['id'];

    protected $hidden = ['created_by', 'updated_by', 'target_reader', 'editorial_summary', 'suggested_links', 'review_status'];

    protected function casts(): array
    {
        return ['author_approved' => 'boolean', 'content_approved' => 'boolean', 'featured' => 'boolean', 'published_at' => 'datetime', 'version' => 'integer', 'reading_minutes' => 'integer'];
    }

    public function category()
    {
        return $this->belongsTo(JournalCategory::class, 'category_id');
    }

    public function cover()
    {
        return $this->belongsTo(MediaAsset::class, 'cover_id');
    }

    public function socialImage()
    {
        return $this->belongsTo(MediaAsset::class, 'social_image_id');
    }

    public function blocks()
    {
        return $this->hasMany(JournalBlock::class)->orderBy('position');
    }

    public function attachments()
    {
        return $this->hasMany(JournalMedia::class);
    }

    public function mediaReferences()
    {
        return $this->hasMany(MediaReference::class);
    }

    public function contentRelations()
    {
        return $this->hasMany(JournalRelation::class)->orderBy('id');
    }

    public function scopeVisible($q)
    {
        $approved = fn ($q) => $q->where('client_approved', true)->where('alt_text', '!=', '');

        return $q->whereIn('status', ['published', 'scheduled'])->where('content_approved', true)->where('review_status', 'approved')->whereNotNull('published_at')->where('published_at', '<=', now())->whereHas('category', fn ($q) => $q->where('active', true))->whereHas('cover', $approved)
            ->where(fn ($q) => $q->whereNull('social_image_id')->orWhereHas('socialImage', $approved))->whereHas('blocks')
            ->whereDoesntHave('blocks', fn ($q) => $q->where('schema_version', '!=', 1)->orWhereNotIn('type', JournalBlockSchema::TYPES))
            ->whereDoesntHave('attachments', fn ($q) => $q->whereDoesntHave('media', $approved));
    }

    public function scopeEditorialOrder($q)
    {
        return $q->orderByDesc('featured')->orderBy('display_order')->orderByDesc('published_at')->orderByDesc('id');
    }

    public function publicUrl(): string
    {
        return route('journal.show', $this->slug);
    }

    public function publicAuthor(): string
    {
        return $this->author_approved && $this->public_author ? $this->public_author : 'TheLeyria';
    }
}

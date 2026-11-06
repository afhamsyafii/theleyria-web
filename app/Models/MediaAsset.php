<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class MediaAsset extends Model
{
    use SoftDeletes;

    protected $guarded = ['id'];

    protected $hidden = ['storage_key', 'variants', 'sha256'];

    protected function casts(): array
    {
        return ['variants' => 'array', 'client_approved' => 'boolean'];
    }

    public function references()
    {
        return $this->hasMany(MediaReference::class);
    }

    public function uploader()
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function variantUrl(string $variant = 'thumb'): string
    {
        return route('admin.media.image', [$this, $variant]);
    }

    public function variantSrcset(): string
    {
        return collect($this->variants)->unique('width')
            ->map(fn ($info, $variant) => $this->variantUrl($variant).' '.$info['width'].'w')->implode(', ');
    }

    public function editorialUrl(string $variant = 'large', bool $preview = false): string
    {
        return $this->portfolioUrl($variant, $preview);
    }

    public function editorialSrcset(bool $preview = false): string
    {
        return $this->portfolioSrcset($preview);
    }

    public function portfolioUrl(string $variant = 'large', bool $preview = false): string
    {
        return $preview ? $this->variantUrl($variant) : route('portfolio.image', [$this, $variant]);
    }

    public function portfolioSrcset(bool $preview = false): string
    {
        return collect($this->variants)->unique('width')->map(fn ($info, $variant) => $this->portfolioUrl($variant, $preview).' '.$info['width'].'w')->implode(', ');
    }

    public function pickerData(): array
    {
        return ['id' => $this->id, 'title' => $this->title, 'alt_text' => $this->alt_text, 'client_approved' => $this->client_approved,
            'width' => $this->width, 'height' => $this->height, 'thumbnail' => $this->variantUrl(),
            'preview' => $this->variantUrl('large')];
    }
}

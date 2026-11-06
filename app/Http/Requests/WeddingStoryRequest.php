<?php

namespace App\Http\Requests;

use Carbon\Carbon;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class WeddingStoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isStaff() ?? false;
    }

    protected function prepareForValidation(): void
    {
        foreach (['featured', 'show_couple', 'show_date', 'show_location', 'show_venue', 'content_approved'] as $field) {
            $this->merge([$field => $this->boolean($field)]);
        }
        if ($this->filled('published_at')) {
            try {
                $this->merge(['published_at' => Carbon::parse($this->published_at, 'Asia/Kuala_Lumpur')->utc()->format('Y-m-d H:i:s')]);
            } catch (\Throwable) { /* Validation reports the original invalid date. */
            }
        }
        if (is_string($this->blocks)) {
            $this->merge(['blocks' => json_decode($this->blocks, true)]);
        }
        if (! $this->filled('slug') && is_string($this->title) && $this->filled('title')) {
            $this->merge(['slug' => Str::slug($this->title)]);
        }
    }

    public function rules(): array
    {
        return [
            'title' => 'required|string|max:255', 'slug' => ['required', 'string', 'max:180', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/'],
            'subtitle' => 'nullable|string|max:500', 'excerpt' => 'nullable|string|max:1000', 'introduction' => 'nullable|string|max:12000', 'couple_names' => 'nullable|string|max:255', 'location' => 'nullable|string|max:255', 'venue' => 'nullable|string|max:255', 'event_date' => 'nullable|date_format:Y-m-d',
            'show_couple' => 'boolean', 'show_location' => 'boolean', 'show_venue' => 'boolean', 'show_date' => 'boolean', 'content_approved' => 'boolean', 'featured' => 'boolean',
            'category_id' => 'nullable|integer|exists:wedding_story_categories,id', 'cover_id' => ['nullable', 'integer', Rule::exists('media_assets', 'id')->whereNull('deleted_at')], 'social_image_id' => ['nullable', 'integer', Rule::exists('media_assets', 'id')->whereNull('deleted_at')],
            'portfolio_collection_id' => 'nullable|integer|exists:portfolio_collections,id', 'video_url' => 'nullable|string|max:500', 'author_display' => 'nullable|string|max:255',
            'display_order' => 'required|integer|min:0|max:100000', 'status' => ['required', Rule::in(['draft', 'scheduled', 'published', 'archived'])], 'published_at' => 'nullable|date', 'version' => 'required|integer|min:0', 'seo_title' => 'nullable|string|max:255', 'seo_description' => 'nullable|string|max:500', 'blocks' => 'present|array|list|max:50',
        ];
    }
}

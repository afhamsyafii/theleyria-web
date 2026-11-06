<?php

namespace App\Http\Requests;

use Carbon\Carbon;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class PortfolioRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isStaff() ?? false;
    }

    protected function prepareForValidation(): void
    {
        foreach (['featured', 'show_date', 'show_location', 'show_venue'] as $field) {
            $this->merge([$field => $this->boolean($field)]);
        }
        if ($this->filled('published_at')) {
            try {
                $this->merge(['published_at' => Carbon::parse($this->published_at, 'Asia/Kuala_Lumpur')->utc()->format('Y-m-d H:i:s')]);
            } catch (\Throwable) { /* Validation reports the original invalid date. */
            }
        }
        if (is_string($this->gallery)) {
            $this->merge(['gallery' => json_decode($this->gallery, true)]);
        }
        if (! $this->filled('slug') && is_string($this->title) && $this->filled('title')) {
            $this->merge(['slug' => Str::slug($this->title)]);
        }
    }

    public function rules(): array
    {
        return [
            'title' => 'required|string|max:255', 'slug' => ['required', 'string', 'max:180', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/'],
            'category_id' => ['nullable', 'integer', 'exists:portfolio_categories,id'], 'description' => 'nullable|string|max:1000', 'introduction' => 'nullable|string|max:10000',
            'location' => 'nullable|string|max:255', 'venue' => 'nullable|string|max:255', 'event_date' => 'nullable|date_format:Y-m-d',
            'show_date' => 'boolean', 'show_location' => 'boolean', 'show_venue' => 'boolean', 'featured' => 'boolean', 'display_order' => 'required|integer|min:0|max:100000',
            'status' => ['required', Rule::in(['draft', 'published', 'archived'])], 'published_at' => 'nullable|date',
            'cover_id' => ['nullable', 'integer', Rule::exists('media_assets', 'id')->whereNull('deleted_at')], 'social_image_id' => ['nullable', 'integer', Rule::exists('media_assets', 'id')->whereNull('deleted_at')],
            'seo_title' => 'nullable|string|max:255', 'seo_description' => 'nullable|string|max:500', 'version' => 'required|integer|min:0',
            'gallery' => 'nullable|array|max:200', 'gallery.*.media_id' => ['required', 'integer', 'distinct', Rule::exists('media_assets', 'id')->whereNull('deleted_at')],
            'gallery.*.caption' => 'nullable|string|max:1000', 'gallery.*.emphasis' => ['required', Rule::in(['standard', 'wide', 'pair'])],
        ];
    }
}

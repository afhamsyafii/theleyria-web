<?php

namespace App\Http\Requests;

use App\Models\Offering;
use App\Services\OfferingPrice;
use Carbon\Carbon;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class OfferingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isStaff() ?? false;
    }

    protected function prepareForValidation(): void
    {
        foreach (['featured', 'most_popular', 'content_approved'] as $field) {
            $this->merge([$field => $this->boolean($field)]);
        }
        if (! $this->filled('slug') && is_string($this->name)) {
            $this->merge(['slug' => Str::slug($this->name)]);
        }
        foreach (['gallery', 'lists'] as $field) {
            if (is_string($this->input($field))) {
                $this->merge([$field => json_decode($this->input($field), true)]);
            }
        }
        if ($this->filled('published_at')) {
            try {
                $this->merge(['published_at' => Carbon::parse($this->published_at, 'Asia/Kuala_Lumpur')->utc()->format('Y-m-d H:i:s')]);
            } catch (\Throwable) {
            }
        }
    }

    public function rules(): array
    {
        $kind = $this->route('kind');

        return [
            'name' => 'required|string|max:255', 'slug' => ['required', 'string', 'max:180', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/'],
            'category_id' => ['nullable', 'integer', Rule::exists('offering_categories', 'id')->where('kind', $kind)],
            'excerpt' => 'nullable|string|max:1000', 'description' => 'nullable|string|max:16000', 'notes' => 'nullable|string|max:4000',
            'cover_id' => ['nullable', 'integer', Rule::exists('media_assets', 'id')->whereNull('deleted_at')],
            'gallery' => 'present|array|list|max:100', 'gallery.*' => 'array:media_id,caption', 'gallery.*.media_id' => 'required|integer|distinct|exists:media_assets,id', 'gallery.*.caption' => 'nullable|string|max:1000',
            'lists' => 'present|array:'.implode(',', Offering::FEATURE_GROUPS), 'lists.*' => 'array|list|max:40', 'lists.*.*' => 'required|string|max:500',
            'coverage_duration' => $kind === 'package' ? 'nullable|string|max:255' : 'prohibited',
            'photographer_count' => $kind === 'package' ? 'nullable|integer|min:0|max:100' : 'prohibited',
            'cinematographer_count' => $kind === 'package' ? 'nullable|integer|min:0|max:100' : 'prohibited',
            'base_price' => $kind === 'package' ? ['nullable', 'string', 'regex:/^\d{1,8}(?:\.\d{1,2})?$/D', 'required_if:price_mode,exact,starting'] : 'prohibited',
            'currency' => $kind === 'package' ? ['required', Rule::in(['MYR', 'SGD'])] : 'prohibited',
            'price_mode' => $kind === 'package' ? ['required', Rule::in(OfferingPrice::MODES)] : 'prohibited',
            'service_ids' => $kind === 'package' ? 'sometimes|array|list|max:30' : 'prohibited', 'service_ids.*' => ['integer', 'distinct', Rule::exists('offerings', 'id')->where('kind', 'service')],
            'addon_ids' => $kind === 'package' ? 'sometimes|array|list|max:50' : 'prohibited', 'addon_ids.*' => 'integer|distinct|exists:package_addons,id',
            'portfolio_ids' => 'sometimes|array|list|max:20', 'portfolio_ids.*' => 'integer|distinct|exists:portfolio_collections,id',
            'story_ids' => 'sometimes|array|list|max:20', 'story_ids.*' => 'integer|distinct|exists:wedding_stories,id',
            'featured' => 'boolean', 'most_popular' => $kind === 'package' ? 'boolean' : 'declined', 'content_approved' => 'boolean',
            'display_order' => 'required|integer|min:0|max:100000', 'status' => ['required', Rule::in(['draft', 'scheduled', 'published', 'archived'])], 'published_at' => 'nullable|date',
            'version' => 'required|integer|min:0', 'seo_title' => 'nullable|string|max:255', 'seo_description' => 'nullable|string|max:500',
        ];
    }
}

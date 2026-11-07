<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\PreparesCommunityInput;
use App\Services\JournalTargets;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class JournalRequest extends FormRequest
{
    use PreparesCommunityInput{prepareForValidation as prepareDates; }

    public function authorize(): bool
    {
        return $this->user()?->isStaff() ?? false;
    }

    protected function booleanFields(): array
    {
        return ['author_approved', 'content_approved', 'featured'];
    }

    protected function prepareForValidation(): void
    {
        $this->prepareDates();
        if (! $this->filled('slug') && is_string($this->title)) {
            $this->merge(['slug' => Str::slug($this->title)]);
        }
        foreach (['blocks', 'relations'] as $field) {
            if (is_string($this->input($field))) {
                $this->merge([$field => json_decode($this->input($field), true)]);
            }
        }
    }

    public function rules(): array
    {
        return ['title' => 'required|string|max:255', 'slug' => ['required', 'string', 'max:180', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/'], 'subtitle' => 'nullable|string|max:500', 'excerpt' => 'nullable|string|max:1000', 'category_id' => 'nullable|integer|exists:journal_categories,id',
            'cover_id' => ['nullable', 'integer', Rule::exists('media_assets', 'id')->whereNull('deleted_at')], 'social_image_id' => ['nullable', 'integer', Rule::exists('media_assets', 'id')->whereNull('deleted_at')],
            'public_author' => 'nullable|string|max:255|required_if:author_approved,true', 'author_bio' => 'nullable|string|max:4000', 'author_approved' => 'boolean', 'content_approved' => 'boolean', 'review_status' => ['required', Rule::in(['not_reviewed', 'in_review', 'approved'])],
            'featured' => 'boolean', 'display_order' => 'required|integer|min:0|max:100000', 'version' => 'required|integer|min:0', 'status' => ['required', Rule::in(['draft', 'scheduled', 'published', 'archived'])], 'published_at' => 'nullable|date',
            'seo_title' => 'nullable|string|max:255', 'seo_description' => 'nullable|string|max:500', 'target_reader' => 'nullable|string|max:500', 'editorial_summary' => 'nullable|string|max:12000', 'suggested_links' => 'nullable|string|max:4000',
            'blocks' => 'present|array|list|max:50', 'relations' => 'sometimes|array|list|max:20', 'relations.*' => 'array:kind,target_id', 'relations.*.kind' => ['required', Rule::in(JournalTargets::TYPES)], 'relations.*.target_id' => 'required|integer|min:1'];
    }
}

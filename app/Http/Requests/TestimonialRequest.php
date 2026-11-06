<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\PreparesCommunityInput;
use App\Models\Testimonial;
use App\Services\CommunityPublishing;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TestimonialRequest extends FormRequest
{
    use PreparesCommunityInput;

    public function authorize(): bool
    {
        return $this->user()?->isStaff() ?? false;
    }

    protected function booleanFields(): array
    {
        return [...Testimonial::PUBLIC_FLAGS, 'featured', 'content_approved'];
    }

    public function rules(): array
    {
        $rules = ['client_name' => 'required|string|max:255', 'partner_name' => 'nullable|string|max:255|required_if:show_partner_name,true', 'title' => 'required|string|max:255', 'review' => 'required|string|max:8000', 'rating' => 'nullable|integer|min:1|max:5', 'event_type' => 'nullable|string|max:255|required_if:show_event_type,true', 'event_date' => 'nullable|date_format:Y-m-d|required_if:show_event_date,true', 'location' => 'nullable|string|max:255|required_if:show_location,true',
            'client_photo_id' => ['nullable', 'integer', 'required_if:show_client_photo,true', Rule::exists('media_assets', 'id')->whereNull('deleted_at')], 'cover_id' => ['nullable', 'integer', 'required_if:show_cover_photo,true', Rule::exists('media_assets', 'id')->whereNull('deleted_at')],
            'portfolio_collection_id' => 'nullable|integer|exists:portfolio_collections,id', 'wedding_story_id' => 'nullable|integer|exists:wedding_stories,id', 'service_id' => ['nullable', 'integer', Rule::exists('offerings', 'id')->where('kind', 'service')], 'package_id' => ['nullable', 'integer', Rule::exists('offerings', 'id')->where('kind', 'package')],
            'consent_status' => ['required', Rule::in(['not_recorded', 'granted', 'withdrawn'])], 'consent_recorded_at' => 'nullable|date|before_or_equal:now', 'consent_reference' => 'nullable|string|max:1000', 'internal_notes' => 'nullable|string|max:4000',
            'status' => ['required', Rule::in(CommunityPublishing::STATUSES)], 'published_at' => 'nullable|date', 'display_order' => 'required|integer|min:0|max:100000', 'version' => 'required|integer|min:0'];
        foreach ($this->booleanFields() as $field) {
            $rules[$field] = 'boolean';
        }

        return $rules;
    }
}

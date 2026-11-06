<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\PreparesCommunityInput;
use App\Services\CommunityPublishing;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FaqRequest extends FormRequest
{
    use PreparesCommunityInput;

    public function authorize(): bool
    {
        return $this->user()?->isStaff() ?? false;
    }

    protected function booleanFields(): array
    {
        return ['active', 'featured', 'content_approved', 'clear_missing_placements'];
    }

    public function rules(): array
    {
        return ['question' => 'required|string|max:500', 'answer' => 'required|string|max:12000', 'category_id' => 'nullable|integer|exists:faq_categories,id', 'active' => 'boolean', 'featured' => 'boolean', 'content_approved' => 'boolean', 'clear_missing_placements' => 'boolean',
            'offering_ids' => 'sometimes|array|list|max:50', 'offering_ids.*' => 'integer|distinct|exists:offerings,id', 'display_order' => 'required|integer|min:0|max:100000', 'version' => 'required|integer|min:0', 'status' => ['required', Rule::in(CommunityPublishing::STATUSES)], 'published_at' => 'nullable|date'];
    }
}

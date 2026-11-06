<?php

namespace App\Http\Requests\Concerns;

use Carbon\Carbon;

trait PreparesCommunityInput
{
    protected function prepareForValidation(): void
    {
        foreach ($this->booleanFields() as $field) {
            $this->merge([$field => $this->boolean($field)]);
        }
        foreach (['published_at', 'consent_recorded_at'] as $field) {
            if (! $this->filled($field)) {
                continue;
            }
            try {
                $this->merge([$field => Carbon::parse($this->input($field), 'Asia/Kuala_Lumpur')->utc()->format('Y-m-d H:i:s')]);
            } catch (\Throwable) {
            }
        }
    }
}

<?php

namespace App\Http\Requests\Engagement;

use App\Models\Engagement;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreEngagementRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Engagement::class) ?? false;
    }

    public function rules(): array
    {
        return [
            'client_id' => ['required', 'uuid', 'exists:clients,id'],
            'title' => ['required', 'string', 'max:255'],
            'engagement_type' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string'],
            'objectives' => ['nullable', 'string'],
            'scope' => ['nullable', 'string'],
            'exclusions' => ['nullable', 'string'],
            'start_date' => ['nullable', 'date'],
            'expected_end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'actual_end_date' => ['nullable', 'date'],
            'consultant_id' => ['nullable', 'uuid', 'exists:users,id'],
            'methodology' => ['nullable', 'string'],
            'selected_frameworks' => ['nullable', 'array'],
            'selected_frameworks.*' => ['string', 'max:120'],
            'status' => ['nullable', Rule::in(Engagement::STATUSES)],
        ];
    }
}

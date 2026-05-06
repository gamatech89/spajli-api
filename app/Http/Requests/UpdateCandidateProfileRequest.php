<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateCandidateProfileRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user() && $this->user()->isCandidate();
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'first_name' => 'sometimes|string|max:100',
            'last_name' => 'sometimes|string|max:100',
            'phone' => 'sometimes|string|max:30',
            'city' => 'sometimes|string|max:100',
            'country' => 'sometimes|nullable|string|max:100',
            'years_of_experience' => 'sometimes|integer|min:0|max:50',
            'positions' => 'sometimes|array',
            'positions.*' => 'string|max:100',
            'industry_ids' => 'sometimes|array|min:1',
            'industry_ids.*' => 'exists:industries,id',
            'location_preference' => 'sometimes|in:anywhere_serbia,specific_cities,abroad,both',
            'preferred_cities' => 'sometimes|nullable|array',
            'preferred_cities.*' => 'string|max:100',
            'preferred_countries' => 'sometimes|nullable|array',
            'preferred_countries.*' => 'string|max:100',
            'preferred_engagement_types' => 'sometimes|nullable|array',
            'preferred_engagement_types.*' => 'in:permanent,seasonal,replacement',
            'preferred_working_hours' => 'sometimes|nullable|array',
            'preferred_working_hours.*' => 'string|max:100',
            'preferred_benefits' => 'sometimes|nullable|array',
            'preferred_benefits.*' => 'string|max:100',
            'salary_expectation_min' => 'sometimes|nullable|numeric|min:0',
        ];
    }
}

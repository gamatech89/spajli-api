<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreJobRequestRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user() && $this->user()->isEmployer();
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'position' => 'required|string|max:255',
            'industry_id' => 'required|exists:industries,id',
            'city' => 'required|string|max:100',
            'engagement_type' => 'required|in:permanent,seasonal,replacement',
            'is_abroad' => 'nullable|boolean',
            'start_date' => 'nullable|date|after_or_equal:today',
            'working_hours' => 'nullable|string|max:255',
            'salary_min' => 'nullable|numeric|min:0',
            'salary_max' => 'nullable|numeric|min:0|gte:salary_min',
            'salary_exact' => 'nullable|numeric|min:0',
            'payment_frequency' => 'required|in:daily,weekly,monthly',
            'accommodation' => 'required|boolean',
            'food' => 'required|boolean',
            'additional_benefits' => 'nullable|string|max:1000',
            'description' => 'required|string|min:50',
            'is_priority' => 'nullable|boolean',
        ];
    }
}

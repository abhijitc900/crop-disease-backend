<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PredictDiseaseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Add Sanctum authentication and ownership checks before deployment.
    }

    public function rules(): array
    {
        return [
            'image' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:8192', 'dimensions:max_width=6000,max_height=6000'],
            'farm_id' => ['nullable', 'integer', 'exists:farms,id'],
            'plot_id' => ['nullable', 'integer', 'exists:plots,id'],
            'follow_up_of_id' => ['nullable', 'integer', 'exists:predictions,id'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
        ];
    }

    public function messages(): array
    {
        return [
            'image.required' => 'Please select a leaf image.',
            'image.image' => 'The uploaded file must be a valid image.',
            'image.max' => 'The image must not exceed 8 MB.',
            'image.dimensions' => 'The image is too large. Use a photo under 6000 × 6000 pixels.',
        ];
    }
}

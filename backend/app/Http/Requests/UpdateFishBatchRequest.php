<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateFishBatchRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'batch_code' => ['sometimes', 'required', 'string', 'max:50'],
            'species' => ['sometimes', 'required', 'string', 'max:120'],
            'weight_kg' => ['sometimes', 'required', 'numeric', 'min:0'],
            'start_time' => ['sometimes', 'nullable', 'date'],
            'target_moisture' => ['sometimes', 'nullable', 'numeric', 'min:0', 'max:100'],
            'current_moisture' => ['sometimes', 'nullable', 'numeric', 'min:0', 'max:100'],
            'status' => ['sometimes', 'required', 'string', 'in:pending,drying,completed,halted'],
            'notes' => ['sometimes', 'nullable', 'string'],
        ];
    }
}

<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreFishBatchRequest extends FormRequest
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
            'batch_code' => ['required', 'string', 'max:50'],
            'species' => ['required', 'string', 'max:120'],
            'weight_kg' => ['required', 'numeric', 'min:0'],
            'start_time' => ['nullable', 'date'],
            'target_moisture' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'current_moisture' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'status' => ['nullable', 'string', 'in:pending,drying,completed,halted'],
            'notes' => ['nullable', 'string'],
        ];
    }
}

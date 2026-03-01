<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateRepairLegalDetailsRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $repair = $this->route('repair');
        return $repair && $this->user()->can('update', $repair);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'fault_description' => ['required', 'string', 'max:1000'],
            'physical_condition_notes' => ['nullable', 'string', 'max:1000'],
            'estimated_cost' => ['nullable', 'numeric', 'min:0'],
            'customer_signature_data' => ['nullable', 'string'],
            'terms_accepted' => ['nullable', 'boolean'],
            'new_photos.*' => ['nullable', 'image', 'mimes:jpeg,png,jpg,gif', 'max:5120'], // Max 5MB per photo
            'removed_photos' => ['nullable', 'array'],
            'removed_photos.*' => ['string'],
        ];
    }
}

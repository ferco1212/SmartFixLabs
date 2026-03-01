<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreRepairRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'customer_id' => 'nullable|integer|exists:customers,id',
            'customer_name' => 'required|string|max:255',
            'customer_phone' => 'nullable|string|max:40',
            'customer_email' => ['nullable', 'string', function ($attribute, $value, $fail) {
                if ($value && strtolower($value) !== 'none' && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
                    $fail('El email debe ser valido o "none".');
                }
            }],
            'brand_name' => 'required|string|max:255',
            'model_name' => 'required|string|max:255',
            'imei' => 'nullable|string|max:50',
            'fault_description' => 'required|string',
            'physical_condition_notes' => 'nullable|string|max:1000',
            'is_warranty_claim' => 'nullable|boolean',
            'terms_accepted' => 'required|boolean|accepted',
            'customer_signature_base64' => 'required|string',
            'no_imei' => 'nullable',
            'pattern' => 'nullable|string',
            'priority' => 'nullable|string',
            'estimated_cost' => 'nullable|numeric',
            'advance_payment' => 'nullable|numeric',
            'is_warranty_claim' => 'nullable|boolean',
            'photos' => 'nullable|array',
            'photos.*' => 'string'
        ];
    }
}

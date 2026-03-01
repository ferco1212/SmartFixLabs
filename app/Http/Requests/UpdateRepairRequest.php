<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Rule;
use Illuminate\Contracts\Validation\Validator;
use App\Enums\RepairStatus;

class UpdateRepairRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Authorized via Gate in controller
    }

    public function rules(): array
    {
        return [
            'ticket_id' => 'required|string',
            'status' => ['required', 'string', Rule::in(array_column(RepairStatus::cases(), 'value'))],
            'technician_notes' => 'nullable|string',
            'notify_customer' => 'boolean',
            'assisting_technicians' => 'nullable|array',
            'assisting_technicians.*' => 'integer',
            'technician_id' => ['nullable', 'integer'],
        ];
    }

    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(response()->json([
            'success' => false,
            'message' => 'Datos de validacion invalidos.',
            'errors' => $validator->errors(),
        ], 422));
    }
}

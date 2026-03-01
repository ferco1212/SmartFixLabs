<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Rule;
use Illuminate\Contracts\Validation\Validator;

class UpdateRepairStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Authorized via Gate in controller
    }

    public function rules(): array
    {
        return [
            'ticket_id' => 'required|string',
            'status_group' => ['required', 'string', Rule::in(['diagnostic', 'in_progress', 'testing', 'ready', 'delivered'])],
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

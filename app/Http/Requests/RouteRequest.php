<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;

class RouteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'origin'      => ['required', 'string', 'min:3'],
            'destination' => ['required', 'string', 'min:3'],
        ];
    }

    public function messages(): array
    {
        return [
            'origin.required'      => 'El origen es requerido.',
            'destination.required' => 'El destino es requerido.',
            'origin.min'           => 'El origen debe tener al menos 3 caracteres.',
            'destination.min'      => 'El destino debe tener al menos 3 caracteres.',
        ];
    }

    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(
            response()->json([
                'success' => false,
                'message' => 'Error de validación',
                'errors'  => $validator->errors(),
            ], 422)
        );
    }
}
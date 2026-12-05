<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class InformePdfRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'sesion_id' => ['nullable', 'integer', 'exists:sesiones_glucosa,id'],
            'desde' => ['required_without:sesion_id', 'nullable', 'date'],
            'hasta' => ['required_without:sesion_id', 'nullable', 'date', 'after_or_equal:desde'],
            'incluir_peso' => ['nullable', 'boolean'],
            'tz' => ['nullable', 'timezone:all'],
        ];
    }
}

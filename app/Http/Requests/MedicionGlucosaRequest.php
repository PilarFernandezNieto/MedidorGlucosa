<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class MedicionGlucosaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * El valor llega como texto ("5.0") para guardarlo exactamente como lo muestra el glucómetro.
     */
    public function rules(): array
    {
        return [
            'valor' => ['required', 'string', 'regex:/^\d{1,4}(\.\d{1,2})?$/', 'numeric', 'gt:0', 'lte:1500'],
            'fecha_hora_medicion' => ['required', 'date'],
        ];
    }
}

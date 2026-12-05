<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SesionGlucosaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'fecha_sesion' => ['required', 'date'],
            'fecha_hora_insulina' => ['nullable', 'date', 'required_with:fecha_hora_segunda_insulina'],
            'fecha_hora_segunda_insulina' => ['nullable', 'date', 'after:fecha_hora_insulina'],
            'nombre_insulina' => ['required', 'string', 'max:100'],
            'dosis_insulina' => ['required', 'numeric', 'gt:0', 'max:50'],
            'unidad_glucosa' => ['required', Rule::in(['mg/dL', 'mmol/L'])],
            'observaciones' => ['nullable', 'string', 'max:2000'],
            'medicion_inicial' => ['nullable', 'array'],
            'medicion_inicial.valor' => ['required_with:medicion_inicial', 'string', 'regex:/^\d{1,4}(\.\d{1,2})?$/', 'numeric', 'gt:0', 'lte:1500'],
            'medicion_inicial.fecha_hora_medicion' => ['required_with:medicion_inicial', 'date'],
        ];
    }
}

<?php

namespace App\Http\Requests;

use App\Models\Gato;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

class GatoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $esCreacion = $this->isMethod('post');

        return [
            'nombre' => ['required', 'string', 'max:100'],
            'fecha_nacimiento' => ['nullable', 'date', 'before_or_equal:today'],
            'peso_inicial' => [$esCreacion ? 'required' : 'sometimes', 'numeric', 'between:0.5,25'],
            'fecha_peso_inicial' => ['bail', 'nullable', 'date', 'before_or_equal:today', $this->noPosteriorAOtrosPesos(...)],
            'insulina_actual' => ['required', 'string', 'max:100'],
            'dosis_actual' => ['required', 'numeric', 'gt:0', 'max:50'],
            'unidad_glucosa' => ['required', Rule::in(['mg/dL', 'mmol/L'])],
        ];
    }

    /** El peso inicial debe ser el primero de la evolución: no puede quedar después de otro registro. */
    private function noPosteriorAOtrosPesos(string $atributo, mixed $valor, Closure $fallo): void
    {
        $primeroPosterior = Gato::first()?->registrosPeso()
            ->where('es_inicial', false)
            ->whereDate('fecha', '<', Carbon::parse($valor))
            ->orderBy('fecha')
            ->first();

        if ($primeroPosterior) {
            $fallo('La fecha del peso inicial no puede ser posterior a otros registros de peso (hay uno del '
                .$primeroPosterior->fecha->format('d/m/Y').').');
        }
    }
}

<?php

namespace App\Http\Requests;

use App\Models\Gato;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;

class RegistroPesoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'fecha' => ['bail', 'required', 'date', 'before_or_equal:today', $this->noAnteriorAlPesoInicial(...)],
            'peso_kg' => ['required', 'numeric', 'between:0.5,25'],
            'observaciones' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /** La evolución del peso empieza en el peso inicial de la ficha. */
    private function noAnteriorAlPesoInicial(string $atributo, mixed $valor, Closure $fallo): void
    {
        $inicial = Gato::first()?->registroPesoInicial;

        if ($inicial && Carbon::parse($valor)->lt($inicial->fecha)) {
            $fallo('La fecha no puede ser anterior al peso inicial ('.$inicial->fecha->format('d/m/Y').').');
        }
    }
}

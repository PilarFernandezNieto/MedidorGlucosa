<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\GatoRequest;
use App\Models\Gato;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class GatoController extends Controller
{
    public function show(): JsonResponse
    {
        return response()->json([
            'gato' => Gato::with('registroPesoInicial')->first(),
        ]);
    }

    public function store(GatoRequest $request): JsonResponse
    {
        if (Gato::exists()) {
            return response()->json([
                'message' => 'Ya existe una ficha de gato registrada.',
            ], 409);
        }

        $datos = $request->validated();

        $gato = DB::transaction(function () use ($datos) {
            $gato = Gato::create([
                'nombre' => $datos['nombre'],
                'fecha_nacimiento' => $datos['fecha_nacimiento'] ?? null,
                'peso_inicial' => $datos['peso_inicial'],
                'insulina_actual' => $datos['insulina_actual'],
                'dosis_actual' => $datos['dosis_actual'],
                'unidad_glucosa' => $datos['unidad_glucosa'],
            ]);

            $gato->registrosPeso()->create([
                'fecha' => $datos['fecha_peso_inicial'] ?? now()->toDateString(),
                'peso_kg' => $gato->peso_inicial,
                'observaciones' => 'Peso inicial',
                'es_inicial' => true,
            ]);

            return $gato;
        });

        return response()->json([
            'gato' => $gato->load('registroPesoInicial'),
        ], 201);
    }

    public function update(GatoRequest $request): JsonResponse
    {
        $gato = Gato::firstOrFail();
        $datos = $request->validated();

        DB::transaction(function () use ($gato, $datos) {
            $gato->update([
                'nombre' => $datos['nombre'],
                'fecha_nacimiento' => $datos['fecha_nacimiento'] ?? null,
                'peso_inicial' => $datos['peso_inicial'] ?? $gato->peso_inicial,
                'insulina_actual' => $datos['insulina_actual'],
                'dosis_actual' => $datos['dosis_actual'],
                'unidad_glucosa' => $datos['unidad_glucosa'],
            ]);

            // El registro de peso inicial refleja siempre el peso inicial de la ficha.
            $inicial = $gato->registroPesoInicial;
            $gato->registrosPeso()->updateOrCreate(
                ['es_inicial' => true],
                [
                    'fecha' => $datos['fecha_peso_inicial'] ?? $inicial?->fecha ?? now()->toDateString(),
                    'peso_kg' => $gato->peso_inicial,
                    'observaciones' => $inicial?->observaciones ?? 'Peso inicial',
                ]
            );
        });

        return response()->json([
            'gato' => $gato->fresh()->load('registroPesoInicial'),
        ]);
    }
}

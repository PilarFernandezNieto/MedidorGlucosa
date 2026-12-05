<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\RegistroPesoRequest;
use App\Models\Gato;
use App\Models\RegistroPeso;
use Illuminate\Http\JsonResponse;

class RegistroPesoController extends Controller
{
    public function index(): JsonResponse
    {
        $gato = Gato::first();

        if (! $gato) {
            return response()->json(['registros' => []]);
        }

        $registros = $gato->registrosPeso()
            ->orderBy('fecha')
            ->orderBy('id')
            ->get();

        return response()->json(['registros' => $registros]);
    }

    public function store(RegistroPesoRequest $request): JsonResponse
    {
        $gato = Gato::first();

        if (! $gato) {
            return response()->json([
                'message' => 'Primero debes configurar la ficha del gato.',
            ], 422);
        }

        $registro = $gato->registrosPeso()->create($request->validated());

        return response()->json(['registro' => $registro], 201);
    }

    public function update(RegistroPesoRequest $request, RegistroPeso $registroPeso): JsonResponse
    {
        if ($registroPeso->es_inicial) {
            return $this->respuestaPesoInicial();
        }

        $registroPeso->update($request->validated());

        return response()->json(['registro' => $registroPeso->fresh()]);
    }

    public function destroy(RegistroPeso $registroPeso): JsonResponse
    {
        if ($registroPeso->es_inicial) {
            return $this->respuestaPesoInicial();
        }

        $registroPeso->delete();

        return response()->json(['ok' => true]);
    }

    /** El peso inicial pertenece a la ficha del gato y solo se cambia desde ella. */
    private function respuestaPesoInicial(): JsonResponse
    {
        return response()->json([
            'message' => 'El peso inicial se modifica desde la ficha del gato.',
        ], 422);
    }
}

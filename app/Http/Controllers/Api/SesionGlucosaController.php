<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\SesionGlucosaRequest;
use App\Models\Gato;
use App\Models\SesionGlucosa;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SesionGlucosaController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $filtros = $request->validate([
            'desde' => ['nullable', 'date'],
            'hasta' => ['nullable', 'date', 'after_or_equal:desde'],
        ]);

        $gato = Gato::first();

        if (! $gato) {
            return response()->json(['sesiones' => []]);
        }

        $query = $gato->sesionesGlucosa()
            ->with('mediciones')
            ->orderByDesc('fecha_sesion')
            ->orderByDesc('id');

        if (! empty($filtros['desde'])) {
            $query->whereDate('fecha_sesion', '>=', $filtros['desde']);
        }

        if (! empty($filtros['hasta'])) {
            $query->whereDate('fecha_sesion', '<=', $filtros['hasta']);
        }

        return response()->json([
            'sesiones' => $query->get(),
        ]);
    }

    public function store(SesionGlucosaRequest $request): JsonResponse
    {
        $gato = Gato::first();

        if (! $gato) {
            return response()->json([
                'message' => 'Primero debes configurar la ficha del gato.',
            ], 422);
        }

        $datos = $request->validated();

        $sesion = DB::transaction(function () use ($gato, $datos) {
            $sesion = $gato->sesionesGlucosa()->create([
                'fecha_sesion' => $datos['fecha_sesion'],
                'fecha_hora_insulina' => ! empty($datos['fecha_hora_insulina'])
                    ? Carbon::parse($datos['fecha_hora_insulina'])->utc()
                    : null,
                'nombre_insulina' => $datos['nombre_insulina'],
                'dosis_insulina' => $datos['dosis_insulina'],
                'unidad_glucosa' => $datos['unidad_glucosa'],
                'observaciones' => $datos['observaciones'] ?? null,
            ]);

            if (! empty($datos['medicion_inicial'])) {
                $sesion->mediciones()->create([
                    'orden' => 1,
                    'valor' => $datos['medicion_inicial']['valor'],
                    'fecha_hora_medicion' => Carbon::parse($datos['medicion_inicial']['fecha_hora_medicion'])->utc(),
                ]);
            }

            return $sesion->load('mediciones');
        });

        return response()->json(['sesion' => $sesion], 201);
    }

    public function show(SesionGlucosa $sesion): JsonResponse
    {
        return response()->json([
            'sesion' => $sesion->load('mediciones'),
        ]);
    }

    public function update(SesionGlucosaRequest $request, SesionGlucosa $sesion): JsonResponse
    {
        $datos = $request->validated();

        $sesion->update([
            'fecha_sesion' => $datos['fecha_sesion'],
            'fecha_hora_insulina' => ! empty($datos['fecha_hora_insulina'])
                ? Carbon::parse($datos['fecha_hora_insulina'])->utc()
                : null,
            'nombre_insulina' => $datos['nombre_insulina'],
            'dosis_insulina' => $datos['dosis_insulina'],
            'unidad_glucosa' => $datos['unidad_glucosa'],
            'observaciones' => $datos['observaciones'] ?? null,
        ]);

        return response()->json([
            'sesion' => $sesion->fresh()->load('mediciones'),
        ]);
    }

    public function destroy(SesionGlucosa $sesion): JsonResponse
    {
        $sesion->delete();

        return response()->json(['ok' => true]);
    }
}

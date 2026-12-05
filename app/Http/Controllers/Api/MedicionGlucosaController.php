<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\MedicionGlucosaRequest;
use App\Models\MedicionGlucosa;
use App\Models\SesionGlucosa;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;

class MedicionGlucosaController extends Controller
{
    public function upsert(MedicionGlucosaRequest $request, SesionGlucosa $sesion, int $orden): JsonResponse
    {
        $datos = $request->validated();

        $medicion = MedicionGlucosa::updateOrCreate(
            [
                'sesion_glucosa_id' => $sesion->id,
                'orden' => $orden,
            ],
            [
                'valor' => $datos['valor'],
                'fecha_hora_medicion' => Carbon::parse($datos['fecha_hora_medicion'])->utc(),
            ]
        );

        return response()->json([
            'medicion' => $medicion,
            'sesion' => $sesion->fresh()->load('mediciones'),
        ]);
    }

    public function destroy(SesionGlucosa $sesion, int $orden): JsonResponse
    {
        $sesion->mediciones()->where('orden', $orden)->delete();

        return response()->json([
            'ok' => true,
            'sesion' => $sesion->fresh()->load('mediciones'),
        ]);
    }
}

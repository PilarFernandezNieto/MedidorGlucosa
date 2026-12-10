<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\InformePdfRequest;
use App\Models\Gato;
use App\Models\SesionGlucosa;
use App\Services\GraficaSvg;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;

class InformePdfController extends Controller
{
    public function __construct(private readonly GraficaSvg $graficaSvg)
    {
    }

    public function __invoke(InformePdfRequest $request): Response
    {
        $datos = $request->validated();
        $gato = Gato::firstOrFail();
        $tz = $datos['tz'] ?? 'Europe/Madrid';
        $incluirPeso = $request->boolean('incluir_peso', empty($datos['sesion_id']));

        if (! empty($datos['sesion_id'])) {
            $sesiones = SesionGlucosa::with('mediciones')
                ->where('gato_id', $gato->id)
                ->where('id', $datos['sesion_id'])
                ->get();

            $tituloPeriodo = 'Control del '.$sesiones->firstOrFail()->fecha_sesion->format('d/m/Y');
        } else {
            $sesiones = $gato->sesionesGlucosa()
                ->with('mediciones')
                ->whereDate('fecha_sesion', '>=', $datos['desde'])
                ->whereDate('fecha_sesion', '<=', $datos['hasta'])
                ->orderBy('fecha_sesion')
                ->orderBy('id')
                ->get();

            $tituloPeriodo = 'Periodo: '.date('d/m/Y', strtotime($datos['desde'])).' - '.date('d/m/Y', strtotime($datos['hasta']));
        }

        // Un control concreto siempre se imprime como control individual.
        $formato = empty($datos['sesion_id']) ? ($datos['formato'] ?? 'controles') : 'controles';

        $graficasSesiones = [];
        $comparativas = [];
        if ($formato === 'comparativa') {
            $comparativas = $this->graficaSvg->comparativas($sesiones);
        } else {
            foreach ($sesiones as $sesion) {
                $graficasSesiones[$sesion->id] = $this->graficaSvg->glucosaSesion($sesion, $tz);
            }
        }

        $registrosPeso = collect();
        $graficaPeso = '';
        if ($incluirPeso) {
            $pesoQuery = $gato->registrosPeso()->orderBy('fecha')->orderBy('id');
            if (empty($datos['sesion_id']) && ! empty($datos['hasta'])) {
                $pesoQuery->whereDate('fecha', '<=', $datos['hasta']);
            }
            $registrosPeso = $pesoQuery->get();
            $graficaPeso = $this->graficaSvg->evolucionPeso($registrosPeso);
        }

        $pdf = Pdf::loadView('pdf.informe', [
            'gato' => $gato,
            'sesiones' => $sesiones,
            'graficasSesiones' => $graficasSesiones,
            'formato' => $formato,
            'comparativas' => $comparativas,
            'registrosPeso' => $registrosPeso,
            'graficaPeso' => $graficaPeso,
            'tituloPeriodo' => $tituloPeriodo,
            'tz' => $tz,
            'generadoEn' => now()->setTimezone($tz)->format('d/m/Y H:i'),
        ])->setPaper('a4', 'portrait');

        $nombreArchivo = ! empty($datos['sesion_id'])
            ? 'informe-glucosa-'.$sesiones->first()->fecha_sesion->format('Y-m-d').'.pdf'
            : 'informe-glucosa-'.$datos['desde'].'_'.$datos['hasta'].'.pdf';

        return $pdf->download($nombreArchivo);
    }
}

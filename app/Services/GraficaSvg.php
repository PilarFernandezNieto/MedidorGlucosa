<?php

namespace App\Services;

use App\Models\MedicionGlucosa;
use App\Models\RegistroPeso;
use App\Models\SesionGlucosa;
use Illuminate\Support\Collection;

class GraficaSvg
{
    public function glucosaSesion(SesionGlucosa $sesion, string $tz = 'Europe/Madrid'): string
    {
        $mediciones = $sesion->mediciones->sortBy('orden')->values();

        if ($mediciones->isEmpty()) {
            return '';
        }

        $width = 640;
        $height = 200;
        $padLeft = 54;
        $padRight = 28;
        $padTop = 24;
        $padBottom = 38;
        $plotW = $width - $padLeft - $padRight;
        $plotH = $height - $padTop - $padBottom;

        $insulinas = array_filter([
            'Insulina' => $sesion->fecha_hora_insulina,
            '2.ª insulina' => $sesion->fecha_hora_segunda_insulina,
        ]);

        $tiempos = $mediciones->map(fn (MedicionGlucosa $m) => $m->fecha_hora_medicion->timestamp)->all();
        foreach ($insulinas as $fechaHora) {
            $tiempos[] = $fechaHora->timestamp;
        }

        $minT = min($tiempos);
        $maxT = max($tiempos);
        if ($maxT <= $minT) {
            $maxT = $minT + 3600;
        }

        $valores = $mediciones->map(fn (MedicionGlucosa $m) => (float) $m->valor)->all();
        $minV = min($valores);
        $maxV = max($valores);
        $margenV = max(($maxV - $minV) * 0.2, $sesion->unidad_glucosa === 'mmol/L' ? 1.5 : 25);
        $yMin = max(0, floor($minV - $margenV));
        $yMax = ceil($maxV + $margenV);
        if ($yMax <= $yMin) {
            $yMax = $yMin + 10;
        }

        $mapX = fn (int $ts): float => $padLeft + (($ts - $minT) / ($maxT - $minT)) * $plotW;
        $mapY = fn (float $val): float => $padTop + (1 - (($val - $yMin) / ($yMax - $yMin))) * $plotH;

        $svg = [];
        $svg[] = '<svg xmlns="http://www.w3.org/2000/svg" width="'.$width.'" height="'.$height.'" viewBox="0 0 '.$width.' '.$height.'">';
        $svg[] = '<rect x="0" y="0" width="'.$width.'" height="'.$height.'" fill="#ffffff"/>';

        // Rejilla horizontal (4 pasos)
        for ($i = 0; $i <= 3; $i++) {
            $frac = $i / 3;
            $valTick = $yMin + ($yMax - $yMin) * $frac;
            $y = round($mapY($valTick), 1);
            $label = $sesion->unidad_glucosa === 'mmol/L'
                ? rtrim(rtrim(number_format($valTick, 1, '.', ''), '0'), '.')
                : (string) round($valTick);
            $svg[] = '<line x1="'.$padLeft.'" y1="'.$y.'" x2="'.($width - $padRight).'" y2="'.$y.'" stroke="#e2e8f0" stroke-width="1"/>';
            $svg[] = '<text x="'.($padLeft - 8).'" y="'.($y + 4).'" text-anchor="end" font-family="DejaVu Sans, sans-serif" font-size="10" fill="#64748b">'.$label.'</text>';
        }

        // Ejes
        $svg[] = '<line x1="'.$padLeft.'" y1="'.$padTop.'" x2="'.$padLeft.'" y2="'.($height - $padBottom).'" stroke="#94a3b8" stroke-width="1.2"/>';
        $svg[] = '<line x1="'.$padLeft.'" y1="'.($height - $padBottom).'" x2="'.($width - $padRight).'" y2="'.($height - $padBottom).'" stroke="#94a3b8" stroke-width="1.2"/>';

        // Etiqueta unidad
        $svg[] = '<text x="8" y="14" font-family="DejaVu Sans, sans-serif" font-size="10" fill="#475569">'.htmlspecialchars($sesion->unidad_glucosa, ENT_XML1).'</text>';

        // Marcas de administración de insulina (una o dos puestas)
        foreach ($insulinas as $texto => $fechaHora) {
            $xIns = round($mapX($fechaHora->timestamp), 1);
            $horaIns = $fechaHora->copy()->setTimezone($tz)->format('H:i');
            $svg[] = '<line x1="'.$xIns.'" y1="'.$padTop.'" x2="'.$xIns.'" y2="'.($height - $padBottom).'" stroke="#0f766e" stroke-width="1.2" stroke-dasharray="4,3"/>';
            // Cerca de los bordes la etiqueta se alinea hacia dentro para que no se corte.
            $ancla = $xIns > $width - 90 ? 'end' : ($xIns < $padLeft + 50 ? 'start' : 'middle');
            $svg[] = '<text x="'.$xIns.'" y="'.($padTop - 6).'" text-anchor="'.$ancla.'" font-family="DejaVu Sans, sans-serif" font-size="9" fill="#0f766e">'.$texto.' '.$horaIns.'</text>';
        }

        // Segmentos rectos entre puntos reales
        $puntos = [];
        foreach ($mediciones as $m) {
            $x = round($mapX($m->fecha_hora_medicion->timestamp), 1);
            $y = round($mapY((float) $m->valor), 1);
            $puntos[] = ['x' => $x, 'y' => $y, 'm' => $m];
        }

        if (count($puntos) > 1) {
            $poly = implode(' ', array_map(fn ($p) => $p['x'].','.$p['y'], $puntos));
            $svg[] = '<polyline fill="none" stroke="#1d4ed8" stroke-width="2.2" points="'.$poly.'"/>';
        }

        // Puntos y etiquetas exactas
        foreach ($puntos as $p) {
            $m = $p['m'];
            $hora = $m->fecha_hora_medicion->copy()->setTimezone($tz)->format('H:i');
            $valorTxt = htmlspecialchars($m->valor, ENT_XML1);

            $svg[] = '<circle cx="'.$p['x'].'" cy="'.$p['y'].'" r="4.5" fill="#1d4ed8" stroke="#ffffff" stroke-width="1.5"/>';
            $svg[] = '<text x="'.$p['x'].'" y="'.($p['y'] - 9).'" text-anchor="middle" font-family="DejaVu Sans, sans-serif" font-size="11" font-weight="bold" fill="#0f172a">'.$valorTxt.'</text>';
            $svg[] = '<text x="'.$p['x'].'" y="'.($height - $padBottom + 15).'" text-anchor="middle" font-family="DejaVu Sans, sans-serif" font-size="10" fill="#334155">'.$hora.'</text>';
            $svg[] = '<text x="'.$p['x'].'" y="'.($height - $padBottom + 27).'" text-anchor="middle" font-family="DejaVu Sans, sans-serif" font-size="9" fill="#64748b">M'.$m->orden.'</text>';
        }

        $svg[] = '</svg>';

        return base64_encode(implode('', $svg));
    }

    /** Máximo de curvas superpuestas en una gráfica (igual que CurvasView.vue). */
    public const MAX_SERIES_COMPARATIVA = 5;

    /** Paleta categórica de CurvasView.vue; el color se asigna por orden. */
    public const COLORES_COMPARATIVA = ['#257de0', '#f47230', '#00b894', '#f2a600', '#ee7fac'];

    /**
     * Agrupa las sesiones comparables (con hora de insulina y mediciones) por unidad
     * y las reparte en gráficas de hasta 5 curvas. Una gráfica solo se genera si
     * tiene al menos 2 curvas.
     *
     * @param  Collection<int, SesionGlucosa>  $sesiones
     * @return list<array{unidad: string, series: list<array{nombre: string, color: string, sesion: SesionGlucosa}>, grafica: string}>
     */
    public function comparativas(Collection $sesiones): array
    {
        $resultado = [];

        $comparables = $sesiones
            ->filter(fn (SesionGlucosa $s) => $s->fecha_hora_insulina !== null && $s->mediciones->isNotEmpty())
            ->groupBy('unidad_glucosa');

        foreach ($comparables as $unidad => $grupo) {
            foreach ($grupo->values()->chunk(self::MAX_SERIES_COMPARATIVA) as $bloque) {
                if ($bloque->count() < 2) {
                    continue;
                }

                $series = $bloque->values()->map(fn (SesionGlucosa $s, int $i) => [
                    'nombre' => $s->fecha_sesion->format('d/m').' · '.rtrim(rtrim(number_format((float) $s->dosis_insulina, 2, '.', ''), '0'), '.').' UI',
                    'color' => self::COLORES_COMPARATIVA[$i],
                    'sesion' => $s,
                ])->all();

                $resultado[] = [
                    'unidad' => (string) $unidad,
                    'series' => $series,
                    'grafica' => $this->comparativaCurvas($series, (string) $unidad),
                ];
            }
        }

        return $resultado;
    }

    /**
     * Varias curvas superpuestas; eje X = horas reales desde la insulina de cada sesión.
     *
     * @param  list<array{nombre: string, color: string, sesion: SesionGlucosa}>  $series
     */
    private function comparativaCurvas(array $series, string $unidad): string
    {
        $width = 640;
        $height = 240;
        $padLeft = 54;
        $padRight = 28;
        $padTop = 24;
        $padBottom = 30;
        $holgura = 14;
        $plotW = $width - $padLeft - $padRight;
        $plotH = $height - $padTop - $padBottom;
        $fuente = 'font-family="DejaVu Sans, sans-serif"';

        $curvas = [];
        foreach ($series as $serie) {
            $sesion = $serie['sesion'];
            $insulina = $sesion->fecha_hora_insulina->timestamp;
            $puntos = $sesion->mediciones->sortBy('orden')->map(fn (MedicionGlucosa $m) => [
                'x' => ($m->fecha_hora_medicion->timestamp - $insulina) / 3600,
                'y' => (float) $m->valor,
            ])->sortBy('x')->values()->all();
            $curvas[] = ['color' => $serie['color'], 'puntos' => $puntos];
        }

        $xs = array_merge([0.0, 12.0], ...array_map(fn ($c) => array_column($c['puntos'], 'x'), $curvas));
        $minX = min($xs);
        $maxX = max($xs);
        $ticksX = [];
        for ($h = 0; $h <= ceil(($maxX - 0.5) / 3) * 3; $h += 3) {
            $ticksX[] = $h;
        }
        $maxEje = max($maxX, end($ticksX));

        $ys = array_merge(...array_map(fn ($c) => array_column($c['puntos'], 'y'), $curvas));
        $maxY = max($ys);
        $paso = $this->pasoRedondo($maxY > 0 ? $maxY : 1, 4);
        $yFin = ceil($maxY / $paso) * $paso;
        if ($yFin - $maxY < $paso * 0.3) {
            $yFin += $paso;
        }

        $mapX = fn (float $x): float => $padLeft + $holgura + (($x - $minX) / ($maxEje - $minX)) * ($plotW - $holgura * 2);
        $mapY = fn (float $y): float => $padTop + (1 - $y / $yFin) * $plotH;

        $svg = [];
        $svg[] = '<svg xmlns="http://www.w3.org/2000/svg" width="'.$width.'" height="'.$height.'" viewBox="0 0 '.$width.' '.$height.'">';
        $svg[] = '<rect x="0" y="0" width="'.$width.'" height="'.$height.'" fill="#ffffff"/>';
        $svg[] = '<text x="8" y="14" '.$fuente.' font-size="10" fill="#475569">'.htmlspecialchars($unidad, ENT_XML1).'</text>';

        for ($v = 0.0; $v <= $yFin + $paso / 2; $v += $paso) {
            $y = round($mapY($v), 1);
            $etiqueta = rtrim(rtrim(number_format($v, 1, '.', ''), '0'), '.');
            $svg[] = '<line x1="'.$padLeft.'" y1="'.$y.'" x2="'.($width - $padRight).'" y2="'.$y.'" stroke="#e2e8f0" stroke-width="1"/>';
            $svg[] = '<text x="'.($padLeft - 8).'" y="'.($y + 4).'" text-anchor="end" '.$fuente.' font-size="10" fill="#64748b">'.$etiqueta.'</text>';
        }

        $svg[] = '<line x1="'.$padLeft.'" y1="'.$padTop.'" x2="'.$padLeft.'" y2="'.($height - $padBottom).'" stroke="#94a3b8" stroke-width="1.2"/>';
        $svg[] = '<line x1="'.$padLeft.'" y1="'.($height - $padBottom).'" x2="'.($width - $padRight).'" y2="'.($height - $padBottom).'" stroke="#94a3b8" stroke-width="1.2"/>';

        foreach ($ticksX as $h) {
            $svg[] = '<text x="'.round($mapX((float) $h), 1).'" y="'.($height - 10).'" text-anchor="middle" '.$fuente.' font-size="10" fill="#475569">'.$h.' h</text>';
        }

        // Marca de la insulina (x = 0)
        $x0 = round($mapX(0.0), 1);
        $svg[] = '<line x1="'.$x0.'" y1="'.$padTop.'" x2="'.$x0.'" y2="'.($height - $padBottom).'" stroke="#0f766e" stroke-width="1.2" stroke-dasharray="4,3"/>';
        $svg[] = '<text x="'.($x0 + 4).'" y="'.($height - $padBottom - 6).'" '.$fuente.' font-size="9" fill="#0f766e">Insulina</text>';

        foreach ($curvas as $curva) {
            $coords = array_map(fn ($p) => [round($mapX($p['x']), 1), round($mapY($p['y']), 1)], $curva['puntos']);
            if (count($coords) > 1) {
                $poly = implode(' ', array_map(fn ($c) => $c[0].','.$c[1], $coords));
                $svg[] = '<polyline fill="none" stroke="'.$curva['color'].'" stroke-width="2.2" points="'.$poly.'"/>';
            }
            foreach ($coords as $c) {
                $svg[] = '<circle cx="'.$c[0].'" cy="'.$c[1].'" r="4.5" fill="'.$curva['color'].'" stroke="#ffffff" stroke-width="1.5"/>';
            }
        }

        $svg[] = '</svg>';

        return base64_encode(implode('', $svg));
    }

    private function pasoRedondo(float $rango, int $divisiones): float
    {
        $bruto = $rango / $divisiones;
        $magnitud = 10 ** floor(log10($bruto));
        $normalizado = $bruto / $magnitud;
        foreach ([1, 2, 2.5, 5, 10] as $factor) {
            if ($normalizado <= $factor) {
                return $factor * $magnitud;
            }
        }

        return 10 * $magnitud;
    }

    /**
     * @param  Collection<int, RegistroPeso>  $registros
     */
    public function evolucionPeso(Collection $registros): string
    {
        $ordenados = $registros->sortBy('fecha')->values();

        if ($ordenados->isEmpty()) {
            return '';
        }

        $width = 640;
        $height = 180;
        $padLeft = 54;
        $padRight = 28;
        $padTop = 22;
        $padBottom = 34;
        $plotW = $width - $padLeft - $padRight;
        $plotH = $height - $padTop - $padBottom;

        $tiempos = $ordenados->map(fn (RegistroPeso $r) => $r->fecha->timestamp)->all();
        $minT = min($tiempos);
        $maxT = max($tiempos);
        if ($maxT <= $minT) {
            $maxT = $minT + 86400;
        }

        $pesos = $ordenados->map(fn (RegistroPeso $r) => (float) $r->peso_kg)->all();
        $minP = min($pesos);
        $maxP = max($pesos);
        $margen = max(($maxP - $minP) * 0.25, 0.3);
        $yMin = max(0, round($minP - $margen, 2));
        $yMax = round($maxP + $margen, 2);
        if ($yMax <= $yMin) {
            $yMax = $yMin + 1;
        }

        $mapX = fn (int $ts): float => $padLeft + (($ts - $minT) / ($maxT - $minT)) * $plotW;
        $mapY = fn (float $val): float => $padTop + (1 - (($val - $yMin) / ($yMax - $yMin))) * $plotH;

        $svg = [];
        $svg[] = '<svg xmlns="http://www.w3.org/2000/svg" width="'.$width.'" height="'.$height.'" viewBox="0 0 '.$width.' '.$height.'">';
        $svg[] = '<rect x="0" y="0" width="'.$width.'" height="'.$height.'" fill="#ffffff"/>';

        for ($i = 0; $i <= 3; $i++) {
            $valTick = $yMin + ($yMax - $yMin) * ($i / 3);
            $y = round($mapY($valTick), 1);
            $label = number_format($valTick, 2, '.', '');
            $svg[] = '<line x1="'.$padLeft.'" y1="'.$y.'" x2="'.($width - $padRight).'" y2="'.$y.'" stroke="#e2e8f0" stroke-width="1"/>';
            $svg[] = '<text x="'.($padLeft - 8).'" y="'.($y + 4).'" text-anchor="end" font-family="DejaVu Sans, sans-serif" font-size="10" fill="#64748b">'.$label.'</text>';
        }

        $svg[] = '<line x1="'.$padLeft.'" y1="'.$padTop.'" x2="'.$padLeft.'" y2="'.($height - $padBottom).'" stroke="#94a3b8" stroke-width="1.2"/>';
        $svg[] = '<line x1="'.$padLeft.'" y1="'.($height - $padBottom).'" x2="'.($width - $padRight).'" y2="'.($height - $padBottom).'" stroke="#94a3b8" stroke-width="1.2"/>';
        $svg[] = '<text x="8" y="14" font-family="DejaVu Sans, sans-serif" font-size="10" fill="#475569">kg</text>';

        $puntos = [];
        foreach ($ordenados as $r) {
            $puntos[] = [
                'x' => round($mapX($r->fecha->timestamp), 1),
                'y' => round($mapY((float) $r->peso_kg), 1),
                'r' => $r,
            ];
        }

        if (count($puntos) > 1) {
            $poly = implode(' ', array_map(fn ($p) => $p['x'].','.$p['y'], $puntos));
            $svg[] = '<polyline fill="none" stroke="#0f766e" stroke-width="2.2" points="'.$poly.'"/>';
        }

        foreach ($puntos as $idx => $p) {
            $r = $p['r'];
            $pesoTxt = rtrim(rtrim(number_format((float) $r->peso_kg, 2, '.', ''), '0'), '.');
            $fechaTxt = $r->fecha->format('d/m');

            $svg[] = '<circle cx="'.$p['x'].'" cy="'.$p['y'].'" r="4" fill="#0f766e" stroke="#ffffff" stroke-width="1.5"/>';
            $svg[] = '<text x="'.$p['x'].'" y="'.($p['y'] - 8).'" text-anchor="middle" font-family="DejaVu Sans, sans-serif" font-size="10" font-weight="bold" fill="#0f172a">'.$pesoTxt.'</text>';

            // Evita solapar fechas si hay muchos pesajes seguidos
            if ($idx === 0 || $idx === count($puntos) - 1 || count($puntos) <= 6) {
                $svg[] = '<text x="'.$p['x'].'" y="'.($height - $padBottom + 15).'" text-anchor="middle" font-family="DejaVu Sans, sans-serif" font-size="9" fill="#475569">'.$fechaTxt.'</text>';
            }
        }

        $svg[] = '</svg>';

        return base64_encode(implode('', $svg));
    }
}

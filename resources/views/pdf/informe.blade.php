<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Informe de seguimiento de glucosa</title>
    <style>
        body {
            font-family: "DejaVu Sans", sans-serif;
            font-size: 11px;
            color: #1e293b;
            line-height: 1.45;
            margin: 0;
            padding: 0;
        }
        .header {
            border-bottom: 2px solid #0f766e;
            padding-bottom: 10px;
            margin-bottom: 16px;
        }
        .header h1 {
            font-size: 18px;
            color: #0f172a;
            margin: 0 0 4px 0;
        }
        .header .sub {
            font-size: 11px;
            color: #475569;
        }
        .card {
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            padding: 10px 12px;
            margin-bottom: 14px;
            page-break-inside: avoid;
        }
        .card-title {
            font-size: 13px;
            font-weight: bold;
            color: #0f172a;
            margin: 0 0 8px 0;
            border-bottom: 1px solid #e2e8f0;
            padding-bottom: 4px;
        }
        table.meta {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 8px;
        }
        table.meta td {
            padding: 3px 6px 3px 0;
            vertical-align: top;
        }
        .label {
            color: #64748b;
            font-weight: bold;
        }
        table.data {
            width: 100%;
            border-collapse: collapse;
            margin-top: 6px;
        }
        table.data th, table.data td {
            border: 1px solid #cbd5e1;
            padding: 5px 7px;
            text-align: left;
        }
        table.data th {
            background-color: #f1f5f9;
            font-weight: bold;
            color: #334155;
        }
        .chart-box {
            margin-top: 10px;
            text-align: center;
        }
        .chart-box img {
            width: 100%;
            max-width: 540px;
            height: auto;
        }
        .notes {
            margin-top: 8px;
            background-color: #f8fafc;
            border-left: 3px solid #94a3b8;
            padding: 6px 8px;
            font-size: 10.5px;
        }
        .footer {
            margin-top: 18px;
            padding-top: 8px;
            border-top: 1px solid #e2e8f0;
            font-size: 9.5px;
            color: #64748b;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>Seguimiento de glucosa felina — {{ $gato->nombre }}</h1>
        <div class="sub">{{ $tituloPeriodo }} · Generado el {{ $generadoEn }}</div>
    </div>

    <div class="card">
        <div class="card-title">Ficha del paciente</div>
        <table class="meta">
            <tr>
                <td><span class="label">Nombre:</span> {{ $gato->nombre }}</td>
                <td><span class="label">Fecha de nacimiento:</span> {{ $gato->fecha_nacimiento ? $gato->fecha_nacimiento->format('d/m/Y') : 'No indicada' }}</td>
            </tr>
            <tr>
                <td><span class="label">Peso inicial:</span> {{ rtrim(rtrim(number_format((float) $gato->peso_inicial, 2, '.', ''), '0'), '.') }} kg</td>
                <td><span class="label">Pauta actual:</span> {{ $gato->insulina_actual }} ({{ rtrim(rtrim(number_format((float) $gato->dosis_actual, 2, '.', ''), '0'), '.') }} UI) · {{ $gato->unidad_glucosa }}</td>
            </tr>
        </table>
    </div>

    @forelse ($formato === 'controles' ? $sesiones : [] as $sesion)
        <div class="card">
            <div class="card-title">Control del {{ $sesion->fecha_sesion->format('d/m/Y') }}</div>
            <table class="meta">
                <tr>
                    <td><span class="label">Insulina:</span> {{ $sesion->nombre_insulina }}</td>
                    <td><span class="label">Dosis administrada:</span> {{ rtrim(rtrim(number_format((float) $sesion->dosis_insulina, 2, '.', ''), '0'), '.') }} UI</td>
                </tr>
                <tr>
                    <td><span class="label">1.ª insulina (hora real):</span> {{ $sesion->fecha_hora_insulina ? $sesion->fecha_hora_insulina->copy()->setTimezone($tz)->format('H:i') : 'No registrada' }}</td>
                    <td><span class="label">2.ª insulina (hora real):</span> {{ $sesion->fecha_hora_segunda_insulina ? $sesion->fecha_hora_segunda_insulina->copy()->setTimezone($tz)->format('d/m H:i') : 'No registrada' }}</td>
                </tr>
                <tr>
                    <td><span class="label">Unidad del glucómetro:</span> {{ $sesion->unidad_glucosa }}</td>
                    <td></td>
                </tr>
            </table>

            <table class="data">
                <thead>
                    <tr>
                        <th>Medición</th>
                        <th>Hora real</th>
                        <th>Valor exacto</th>
                    </tr>
                </thead>
                <tbody>
                    @php
                        $etiquetas = [1 => '1.ª (Pre-insulina)', 2 => '2.ª (~6 h)', 3 => '3.ª (~12 h)'];
                        $porOrden = $sesion->mediciones->keyBy('orden');
                    @endphp
                    @foreach ([1, 2, 3] as $orden)
                        @php $m = $porOrden->get($orden); @endphp
                        <tr>
                            <td>{{ $etiquetas[$orden] }}</td>
                            <td>{{ $m ? $m->fecha_hora_medicion->copy()->setTimezone($tz)->format('d/m/Y H:i') : '—' }}</td>
                            <td>{{ $m ? $m->valor.' '.$sesion->unidad_glucosa : '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            @if (! empty($graficasSesiones[$sesion->id]))
                <div class="chart-box">
                    <img src="data:image/svg+xml;base64,{{ $graficasSesiones[$sesion->id] }}" alt="Gráfica de glucosa">
                </div>
            @endif

            @if ($sesion->observaciones)
                <div class="notes">
                    <strong>Observaciones:</strong> {{ $sesion->observaciones }}
                </div>
            @endif
        </div>
    @empty
        @if ($formato === 'controles' || $sesiones->isEmpty())
            <div class="card">
                No hay sesiones de glucosa registradas en el periodo seleccionado.
            </div>
        @endif
    @endforelse

    @if ($formato === 'comparativa' && $sesiones->isNotEmpty() && empty($comparativas))
        <div class="card">
            No hay al menos dos controles comparables en el periodo (se necesitan hora de insulina y mediciones, con la misma unidad).
        </div>
    @endif

    @foreach ($comparativas as $comparativa)
        <div class="card">
            <div class="card-title">Comparativa de curvas ({{ $comparativa['unidad'] }})</div>
            <div class="chart-box">
                <img src="data:image/svg+xml;base64,{{ $comparativa['grafica'] }}" alt="Comparativa de curvas de glucosa">
            </div>
            <div class="notes">Eje horizontal: horas reales desde la administración de la insulina de cada control.</div>
            <table class="data">
                <thead>
                    <tr>
                        <th>Control</th>
                        <th>1.ª</th>
                        <th>2.ª</th>
                        <th>3.ª</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($comparativa['series'] as $serie)
                        @php $porOrden = $serie['sesion']->mediciones->keyBy('orden'); @endphp
                        <tr>
                            <td>
                                <span style="display:inline-block;width:9px;height:9px;background-color:{{ $serie['color'] }};"></span>
                                {{ $serie['nombre'] }}
                            </td>
                            @foreach ([1, 2, 3] as $orden)
                                <td>{{ $porOrden->has($orden) ? $porOrden->get($orden)->valor : '—' }}</td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endforeach

    @if ($registrosPeso->isNotEmpty())
        <div class="card">
            <div class="card-title">Evolución del peso</div>
            @if ($graficaPeso)
                <div class="chart-box">
                    <img src="data:image/svg+xml;base64,{{ $graficaPeso }}" alt="Gráfica de peso">
                </div>
            @endif
            <table class="data">
                <thead>
                    <tr>
                        <th>Fecha</th>
                        <th>Peso (kg)</th>
                        <th>Observaciones</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($registrosPeso as $peso)
                        <tr>
                            <td>{{ $peso->fecha->format('d/m/Y') }}</td>
                            <td>{{ rtrim(rtrim(number_format((float) $peso->peso_kg, 2, '.', ''), '0'), '.') }} kg</td>
                            <td>{{ $peso->observaciones ?? '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    <div class="footer">
        Registro objetivo de mediciones realizadas en domicilio para valoración veterinaria. Este informe no contiene interpretaciones clínicas automáticas.
    </div>
</body>
</html>

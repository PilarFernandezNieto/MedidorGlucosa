<?php

namespace Tests\Feature;

use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InformePdfTest extends TestCase
{
    use RefreshDatabase;

    public function test_genera_pdf_de_sesion_individual_y_de_periodo_con_peso(): void
    {
        $usuario = Usuario::factory()->create();

        $this->actingAs($usuario)->postJson('/api/gato', [
            'nombre' => 'Miso',
            'fecha_nacimiento' => '2018-05-10',
            'peso_inicial' => 4.85,
            'fecha_peso_inicial' => '2026-11-01',
            'insulina_actual' => 'ProZinc',
            'dosis_actual' => 2.5,
            'unidad_glucosa' => 'mg/dL',
        ])->assertCreated();

        $this->actingAs($usuario)->postJson('/api/pesos', [
            'fecha' => '2026-11-28',
            'peso_kg' => 4.70,
            'observaciones' => 'Estable',
        ])->assertCreated();

        $s = $this->actingAs($usuario)->postJson('/api/sesiones', [
            'fecha_sesion' => '2026-12-01',
            'fecha_hora_insulina' => '2026-12-01T08:00:00+01:00',
            'fecha_hora_segunda_insulina' => '2026-12-01T20:10:00+01:00',
            'nombre_insulina' => 'ProZinc',
            'dosis_insulina' => 2.5,
            'unidad_glucosa' => 'mg/dL',
            'observaciones' => 'Comio normal',
            'medicion_inicial' => [
                'valor' => '290',
                'fecha_hora_medicion' => '2026-12-01T07:55:00+01:00',
            ],
        ])->assertCreated();

        $sesionId = $s->json('sesion.id');

        $this->actingAs($usuario)->putJson("/api/sesiones/{$sesionId}/mediciones/2", [
            'valor' => '145',
            'fecha_hora_medicion' => '2026-12-01T14:10:00+01:00',
        ])->assertOk();

        $this->actingAs($usuario)->putJson("/api/sesiones/{$sesionId}/mediciones/3", [
            'valor' => '255',
            'fecha_hora_medicion' => '2026-12-01T20:05:00+01:00',
        ])->assertOk();

        // PDF individual
        $respIndividual = $this->actingAs($usuario)
            ->get("/api/informes/pdf?sesion_id={$sesionId}&tz=Europe/Madrid");

        $respIndividual->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $respIndividual->headers->get('content-type'));
        $this->assertStringStartsWith('%PDF-', $respIndividual->getContent());

        // PDF por periodo con evolucion de peso
        $respPeriodo = $this->actingAs($usuario)
            ->get('/api/informes/pdf?desde=2026-11-01&hasta=2026-12-02&incluir_peso=1&tz=Europe/Madrid');

        $respPeriodo->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $respPeriodo->headers->get('content-type'));
        $this->assertStringStartsWith('%PDF-', $respPeriodo->getContent());
    }

    public function test_informe_pdf_requiere_sesion_o_rango_de_fechas(): void
    {
        $usuario = Usuario::factory()->create();

        $this->actingAs($usuario)
            ->getJson('/api/informes/pdf')
            ->assertUnprocessable();
    }
}

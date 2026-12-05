<?php

namespace Tests\Feature;

use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SesionesYMedicionesTest extends TestCase
{
    use RefreshDatabase;

    private function crearUsuarioYGato(): Usuario
    {
        $usuario = Usuario::factory()->create();

        $this->actingAs($usuario)->postJson('/api/gato', [
            'nombre' => 'Miso',
            'peso_inicial' => 4.8,
            'insulina_actual' => 'Caninsulin',
            'dosis_actual' => 2.0,
            'unidad_glucosa' => 'mg/dL',
        ])->assertCreated();

        return $usuario;
    }

    public function test_guardado_progresivo_y_calculo_de_horas_previstas(): void
    {
        $usuario = $this->crearUsuarioYGato();

        // Paso 1: Crear sesion con medicion pre-insulina y hora real de insulina (+01:00 -> UTC)
        $creada = $this->actingAs($usuario)->postJson('/api/sesiones', [
            'fecha_sesion' => '2026-12-01',
            'fecha_hora_insulina' => '2026-12-01T08:00:00+01:00',
            'nombre_insulina' => 'Caninsulin',
            'dosis_insulina' => 2.0,
            'unidad_glucosa' => 'mg/dL',
            'observaciones' => 'Comio bien antes de la inyeccion',
            'medicion_inicial' => [
                'valor' => '287',
                'fecha_hora_medicion' => '2026-12-01T07:55:00+01:00',
            ],
        ])->assertCreated();

        $sesionId = $creada->json('sesion.id');

        // 08:00+01:00 = 07:00Z => +6h = 13:00Z, +12h = 19:00Z
        $creada->assertJsonPath('sesion.hora_prevista_segunda', '2026-12-01T13:00:00+00:00')
            ->assertJsonPath('sesion.hora_prevista_tercera', '2026-12-01T19:00:00+00:00')
            ->assertJsonCount(1, 'sesion.mediciones')
            ->assertJsonPath('sesion.mediciones.0.valor', '287');

        // Paso 2: 6h15m despues se registra la segunda medicion
        $this->actingAs($usuario)->putJson("/api/sesiones/{$sesionId}/mediciones/2", [
            'valor' => '142',
            'fecha_hora_medicion' => '2026-12-01T14:15:00+01:00',
        ])->assertOk()->assertJsonCount(2, 'sesion.mediciones');

        // Paso 3: tercera medicion
        $this->actingAs($usuario)->putJson("/api/sesiones/{$sesionId}/mediciones/3", [
            'valor' => '264',
            'fecha_hora_medicion' => '2026-12-01T20:05:00+01:00',
        ])->assertOk()->assertJsonCount(3, 'sesion.mediciones');

        // Orden invalido (4) debe rechazarse con 404
        $this->actingAs($usuario)->putJson("/api/sesiones/{$sesionId}/mediciones/4", [
            'valor' => '200',
            'fecha_hora_medicion' => '2026-12-01T22:00:00+01:00',
        ])->assertNotFound();

        // Borrar medicion 3 puntual
        $this->actingAs($usuario)->deleteJson("/api/sesiones/{$sesionId}/mediciones/3")
            ->assertOk()
            ->assertJsonCount(2, 'sesion.mediciones');
    }

    public function test_conserva_insulina_y_dosis_historica_al_cambiar_pauta_y_valores_mmol_exactos(): void
    {
        $usuario = $this->crearUsuarioYGato();

        $s1 = $this->actingAs($usuario)->postJson('/api/sesiones', [
            'fecha_sesion' => '2026-11-20',
            'fecha_hora_insulina' => '2026-11-20T08:00:00+01:00',
            'nombre_insulina' => 'Caninsulin',
            'dosis_insulina' => 2.0,
            'unidad_glucosa' => 'mg/dL',
        ])->assertCreated();

        // Veterinario cambia insulina, dosis y glucometro a mmol/L
        $this->actingAs($usuario)->putJson('/api/gato', [
            'nombre' => 'Miso',
            'insulina_actual' => 'Lantus',
            'dosis_actual' => 1.5,
            'unidad_glucosa' => 'mmol/L',
        ])->assertOk();

        $s2 = $this->actingAs($usuario)->postJson('/api/sesiones', [
            'fecha_sesion' => '2026-11-25',
            'fecha_hora_insulina' => '2026-11-25T08:00:00+01:00',
            'nombre_insulina' => 'Lantus',
            'dosis_insulina' => 1.5,
            'unidad_glucosa' => 'mmol/L',
            'medicion_inicial' => [
                'valor' => '5.0',
                'fecha_hora_medicion' => '2026-11-25T07:55:00+01:00',
            ],
        ])->assertCreated();

        // La sesion antigua conserva intacta su pauta original
        $this->actingAs($usuario)->getJson('/api/sesiones/'.$s1->json('sesion.id'))
            ->assertOk()
            ->assertJsonPath('sesion.nombre_insulina', 'Caninsulin')
            ->assertJsonPath('sesion.dosis_insulina', 2)
            ->assertJsonPath('sesion.unidad_glucosa', 'mg/dL');

        // La nueva sesion conserva "5.0" exacto, tal como lo muestra el glucometro
        $this->assertSame('5.0', $s2->json('sesion.mediciones.0.valor'));

        // Se rechaza un valor numerico (perderia el formato), con coma o con mas de 2 decimales
        $sesionId = $s2->json('sesion.id');
        foreach ([5.0, '5,0', '5.123', '0'] as $valorInvalido) {
            $this->actingAs($usuario)->putJson("/api/sesiones/{$sesionId}/mediciones/2", [
                'valor' => $valorInvalido,
                'fecha_hora_medicion' => '2026-11-25T14:00:00+01:00',
            ])->assertUnprocessable()->assertJsonValidationErrors('valor');
        }
        $this->assertDatabaseCount('mediciones_glucosa', 1);

        // Los mensajes de validacion llegan en espanol
        $this->actingAs($usuario)->putJson("/api/sesiones/{$sesionId}/mediciones/2", [])
            ->assertUnprocessable()
            ->assertJsonPath('errors.valor.0', 'El campo valor es obligatorio.')
            ->assertJsonPath('errors.fecha_hora_medicion.0', 'El campo hora de la medición es obligatorio.');

        // Historial ordenado descendente y filtrable por fechas
        $this->actingAs($usuario)->getJson('/api/sesiones')
            ->assertOk()
            ->assertJsonCount(2, 'sesiones')
            ->assertJsonPath('sesiones.0.fecha_sesion', '2026-11-25');

        $this->actingAs($usuario)->getJson('/api/sesiones?desde=2026-11-22&hasta=2026-11-30')
            ->assertOk()
            ->assertJsonCount(1, 'sesiones')
            ->assertJsonPath('sesiones.0.fecha_sesion', '2026-11-25');
    }

    /** Datos válidos de una sesión con la primera insulina a las 08:00 (hora de Madrid) */
    private function datosSesion(array $cambios = []): array
    {
        return array_merge([
            'fecha_sesion' => '2026-12-01',
            'fecha_hora_insulina' => '2026-12-01T08:00:00+01:00',
            'nombre_insulina' => 'Caninsulin',
            'dosis_insulina' => 2,
            'unidad_glucosa' => 'mg/dL',
        ], $cambios);
    }

    public function test_registra_la_segunda_insulina_sin_cambiar_las_horas_previstas(): void
    {
        // Preparar
        $usuario = $this->crearUsuarioYGato();
        $sesionId = $this->actingAs($usuario)->postJson('/api/sesiones', $this->datosSesion())->json('sesion.id');

        // Actuar
        $response = $this->actingAs($usuario)->putJson(
            "/api/sesiones/{$sesionId}",
            $this->datosSesion(['fecha_hora_segunda_insulina' => '2026-12-01T20:10:00+01:00'])
        );

        // Comprobar
        $response->assertOk() // 200
            ->assertJsonPath('sesion.fecha_hora_segunda_insulina', '2026-12-01T19:10:00.000000Z')
            ->assertJsonPath('sesion.hora_prevista_segunda', '2026-12-01T13:00:00+00:00')
            ->assertJsonPath('sesion.hora_prevista_tercera', '2026-12-01T19:00:00+00:00');
    }

    public function test_la_segunda_insulina_debe_ser_posterior_a_la_primera(): void
    {
        // Preparar
        $usuario = $this->crearUsuarioYGato();
        $sesionId = $this->actingAs($usuario)->postJson('/api/sesiones', $this->datosSesion())->json('sesion.id');

        // Actuar
        $response = $this->actingAs($usuario)->putJson(
            "/api/sesiones/{$sesionId}",
            $this->datosSesion(['fecha_hora_segunda_insulina' => '2026-12-01T07:30:00+01:00'])
        );

        // Comprobar
        $response->assertUnprocessable() // 422
            ->assertJsonValidationErrors('fecha_hora_segunda_insulina');
        $this->assertDatabaseHas('sesiones_glucosa', ['id' => $sesionId, 'fecha_hora_segunda_insulina' => null]);
    }

    public function test_no_se_registra_la_segunda_insulina_sin_la_primera(): void
    {
        // Preparar
        $usuario = $this->crearUsuarioYGato();

        // Actuar
        $response = $this->actingAs($usuario)->postJson('/api/sesiones', $this->datosSesion([
            'fecha_hora_insulina' => null,
            'fecha_hora_segunda_insulina' => '2026-12-01T20:10:00+01:00',
        ]));

        // Comprobar
        $response->assertUnprocessable() // 422
            ->assertJsonValidationErrors('fecha_hora_insulina');
        $this->assertDatabaseCount('sesiones_glucosa', 0);
    }
}

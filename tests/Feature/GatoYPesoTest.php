<?php

namespace Tests\Feature;

use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GatoYPesoTest extends TestCase
{
    use RefreshDatabase;

    public function test_crear_ficha_del_gato_crea_primer_registro_de_peso(): void
    {
        $usuario = Usuario::factory()->create();

        $this->actingAs($usuario)
            ->postJson('/api/gato', [
                'nombre' => 'Miso',
                'fecha_nacimiento' => '2018-05-10',
                'peso_inicial' => 4.85,
                'fecha_peso_inicial' => '2026-11-01',
                'insulina_actual' => 'ProZinc',
                'dosis_actual' => 2.5,
                'unidad_glucosa' => 'mg/dL',
            ])
            ->assertCreated()
            ->assertJsonPath('gato.nombre', 'Miso')
            ->assertJsonPath('gato.insulina_actual', 'ProZinc')
            ->assertJsonPath('gato.dosis_actual', 2.5);

        $this->actingAs($usuario)
            ->getJson('/api/pesos')
            ->assertOk()
            ->assertJsonCount(1, 'registros')
            ->assertJsonPath('registros.0.peso_kg', 4.85)
            ->assertJsonPath('registros.0.fecha', '2026-11-01');
    }

    public function test_no_permite_crear_dos_fichas_de_gato(): void
    {
        $usuario = Usuario::factory()->create();

        $payload = [
            'nombre' => 'Miso',
            'peso_inicial' => 4.8,
            'insulina_actual' => 'Lantus',
            'dosis_actual' => 1.5,
            'unidad_glucosa' => 'mmol/L',
        ];

        $this->actingAs($usuario)->postJson('/api/gato', $payload)->assertCreated();
        $this->actingAs($usuario)->postJson('/api/gato', $payload)->assertStatus(409);
    }

    public function test_actualizar_pauta_del_gato_y_crud_de_pesos(): void
    {
        $usuario = Usuario::factory()->create();

        $this->actingAs($usuario)->postJson('/api/gato', [
            'nombre' => 'Miso',
            'peso_inicial' => 4.8,
            'fecha_peso_inicial' => '2026-11-01',
            'insulina_actual' => 'Caninsulin',
            'dosis_actual' => 2.0,
            'unidad_glucosa' => 'mg/dL',
        ])->assertCreated();

        $this->actingAs($usuario)->putJson('/api/gato', [
            'nombre' => 'Miso',
            'insulina_actual' => 'Lantus',
            'dosis_actual' => 1.75,
            'unidad_glucosa' => 'mmol/L',
        ])->assertOk()
            ->assertJsonPath('gato.insulina_actual', 'Lantus')
            ->assertJsonPath('gato.dosis_actual', 1.75)
            ->assertJsonPath('gato.unidad_glucosa', 'mmol/L');

        $creado = $this->actingAs($usuario)->postJson('/api/pesos', [
            'fecha' => '2026-11-15',
            'peso_kg' => 4.65,
            'observaciones' => 'Pesado antes de cenar',
        ])->assertCreated();

        $id = $creado->json('registro.id');

        $this->actingAs($usuario)->putJson("/api/pesos/{$id}", [
            'fecha' => '2026-11-15',
            'peso_kg' => 4.70,
            'observaciones' => 'Corregido',
        ])->assertOk()->assertJsonPath('registro.peso_kg', 4.7);

        $this->actingAs($usuario)->getJson('/api/pesos')
            ->assertOk()
            ->assertJsonCount(2, 'registros');

        $this->actingAs($usuario)->deleteJson("/api/pesos/{$id}")->assertOk();

        $this->actingAs($usuario)->getJson('/api/pesos')
            ->assertOk()
            ->assertJsonCount(1, 'registros');
    }
}

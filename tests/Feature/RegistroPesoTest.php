<?php

namespace Tests\Feature;

use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class RegistroPesoTest extends TestCase
{
    use RefreshDatabase;

    /** Datos válidos de un registro de peso; cada test cambia solo lo que necesita */
    private function datosValidos(array $cambios = []): array
    {
        return array_merge([
            'fecha' => '2026-11-15',
            'peso_kg' => 4.65,
            'observaciones' => 'Antes de cenar',
        ], $cambios);
    }

    /** Datos válidos de la ficha; el peso inicial es del 1 de noviembre */
    private function datosFicha(array $cambios = []): array
    {
        return array_merge([
            'nombre' => 'Miso',
            'peso_inicial' => 4.8,
            'fecha_peso_inicial' => '2026-11-01',
            'insulina_actual' => 'Caninsulin',
            'dosis_actual' => 2,
            'unidad_glucosa' => 'mg/dL',
        ], $cambios);
    }

    /** Crea la ficha por la API (no hay factory de Gato) y devuelve el id del registro de peso inicial */
    private function crearFichaConUsuario(): int
    {
        $this->actingAs(Usuario::factory()->create());
        $this->postJson('/api/gato', $this->datosFicha())->assertCreated();

        return $this->getJson('/api/pesos')->json('registros.0.id');
    }

    /** Casos que la validación debe rechazar: [campo, valor] */
    public static function datosNoValidos(): array
    {
        return [
            'fecha anterior al peso inicial' => ['fecha', '2026-10-31'],
            'fecha futura' => ['fecha', date('Y-m-d', strtotime('+1 day'))],
            'fecha que no es fecha' => ['fecha', 'mañana'],
            'fecha vacía' => ['fecha', ''],
            'peso por debajo de 0,5' => ['peso_kg', 0.49],
            'peso por encima de 25' => ['peso_kg', 25.01],
            'peso no numérico' => ['peso_kg', 'cuatro'],
            'observaciones de 1001 caracteres' => ['observaciones', str_repeat('a', 1001)],
        ];
    }

    /** Valores límite que se deben aceptar: [campo, valor] */
    public static function datosLimiteValidos(): array
    {
        return [
            'mismo día que el peso inicial' => ['fecha', '2026-11-01'],
            'peso mínimo 0,5' => ['peso_kg', 0.5],
            'peso máximo 25' => ['peso_kg', 25],
            'observaciones de 1000 caracteres' => ['observaciones', str_repeat('a', 1000)],
        ];
    }

    public function test_un_invitado_no_puede_registrar_pesos(): void
    {
        // Preparar: sin autenticación

        // Actuar
        $response = $this->postJson('/api/pesos', $this->datosValidos());

        // Comprobar
        $response->assertUnauthorized(); // 401
        $this->assertDatabaseCount('registros_peso', 0);
    }

    public function test_crear_la_ficha_marca_su_peso_como_peso_inicial(): void
    {
        // Preparar
        $this->actingAs(Usuario::factory()->create());

        // Actuar
        $response = $this->postJson('/api/gato', $this->datosFicha());

        // Comprobar
        $response->assertCreated() // 201
            ->assertJsonPath('gato.registro_peso_inicial.fecha', '2026-11-01')
            ->assertJsonPath('gato.registro_peso_inicial.peso_kg', 4.8)
            ->assertJsonPath('gato.registro_peso_inicial.es_inicial', true);
        $this->assertDatabaseCount('registros_peso', 1);
    }

    public function test_la_evolucion_del_peso_empieza_por_el_peso_inicial(): void
    {
        // Preparar
        $this->crearFichaConUsuario();
        $this->postJson('/api/pesos', $this->datosValidos(['fecha' => '2026-11-20']))->assertCreated();
        $this->postJson('/api/pesos', $this->datosValidos(['fecha' => '2026-11-10']))->assertCreated();

        // Actuar
        $response = $this->getJson('/api/pesos');

        // Comprobar
        $response->assertOk() // 200
            ->assertJsonCount(3, 'registros')
            ->assertJsonPath('registros.0.es_inicial', true)
            ->assertJsonPath('registros.0.fecha', '2026-11-01')
            ->assertJsonPath('registros.1.fecha', '2026-11-10')
            ->assertJsonPath('registros.2.fecha', '2026-11-20');
    }

    public function test_cambiar_el_peso_inicial_en_la_ficha_actualiza_su_registro(): void
    {
        // Preparar
        $idInicial = $this->crearFichaConUsuario();

        // Actuar
        $response = $this->putJson('/api/gato', $this->datosFicha(['peso_inicial' => 4.95, 'fecha_peso_inicial' => '2026-10-28']));

        // Comprobar
        $response->assertOk() // 200
            ->assertJsonPath('gato.peso_inicial', 4.95)
            ->assertJsonPath('gato.registro_peso_inicial.id', $idInicial)
            ->assertJsonPath('gato.registro_peso_inicial.fecha', '2026-10-28');
        $this->assertDatabaseHas('registros_peso', ['id' => $idInicial, 'peso_kg' => 4.95, 'es_inicial' => true]);
        $this->assertDatabaseCount('registros_peso', 1);
    }

    public function test_cambiar_la_pauta_sin_enviar_peso_conserva_el_peso_inicial(): void
    {
        // Preparar
        $idInicial = $this->crearFichaConUsuario();

        // Actuar
        $response = $this->putJson('/api/gato', [
            'nombre' => 'Miso',
            'insulina_actual' => 'Lantus',
            'dosis_actual' => 1.5,
            'unidad_glucosa' => 'mmol/L',
        ]);

        // Comprobar
        $response->assertOk(); // 200
        $this->assertDatabaseHas('registros_peso', ['id' => $idInicial, 'fecha' => '2026-11-01', 'peso_kg' => 4.8]);
        $this->assertDatabaseCount('registros_peso', 1);
    }

    public function test_la_fecha_del_peso_inicial_no_puede_quedar_despues_de_otros_pesos(): void
    {
        // Preparar
        $idInicial = $this->crearFichaConUsuario();
        $this->postJson('/api/pesos', $this->datosValidos(['fecha' => '2026-11-15']))->assertCreated();

        // Actuar
        $response = $this->putJson('/api/gato', $this->datosFicha(['fecha_peso_inicial' => '2026-11-20']));

        // Comprobar
        $response->assertUnprocessable() // 422
            ->assertJsonValidationErrors('fecha_peso_inicial');
        $this->assertDatabaseHas('registros_peso', ['id' => $idInicial, 'fecha' => '2026-11-01']);
    }

    public function test_el_peso_inicial_no_se_puede_editar_desde_pesos(): void
    {
        // Preparar
        $idInicial = $this->crearFichaConUsuario();

        // Actuar
        $response = $this->putJson("/api/pesos/{$idInicial}", $this->datosValidos(['peso_kg' => 3]));

        // Comprobar
        $response->assertUnprocessable() // 422
            ->assertJsonPath('message', 'El peso inicial se modifica desde la ficha del gato.');
        $this->assertDatabaseHas('registros_peso', ['id' => $idInicial, 'peso_kg' => 4.8, 'fecha' => '2026-11-01']);
    }

    public function test_el_peso_inicial_no_se_puede_borrar_desde_pesos(): void
    {
        // Preparar
        $idInicial = $this->crearFichaConUsuario();

        // Actuar
        $response = $this->deleteJson("/api/pesos/{$idInicial}");

        // Comprobar
        $response->assertUnprocessable(); // 422
        $this->assertDatabaseHas('registros_peso', ['id' => $idInicial]);
    }

    #[DataProvider('datosNoValidos')]
    public function test_no_se_registra_un_peso_con_datos_no_validos(string $campo, mixed $valor): void
    {
        // Preparar
        $this->crearFichaConUsuario();

        // Actuar
        $response = $this->postJson('/api/pesos', $this->datosValidos([$campo => $valor]));

        // Comprobar
        $response->assertUnprocessable() // 422
            ->assertJsonValidationErrors($campo);
        $this->assertDatabaseCount('registros_peso', 1);
    }

    #[DataProvider('datosLimiteValidos')]
    public function test_se_registra_un_peso_con_valores_limite(string $campo, mixed $valor): void
    {
        // Preparar
        $this->crearFichaConUsuario();

        // Actuar
        $response = $this->postJson('/api/pesos', $this->datosValidos([$campo => $valor]));

        // Comprobar
        $response->assertCreated() // 201
            ->assertJsonPath('registro.es_inicial', false);
        $this->assertDatabaseCount('registros_peso', 2);
    }
}

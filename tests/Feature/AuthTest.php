<?php

namespace Tests\Feature;

use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_usuario_no_autenticado_no_puede_consultar_perfil(): void
    {
        $this->getJson('/api/usuario')->assertUnauthorized();
    }

    public function test_usuario_puede_iniciar_y_cerrar_sesion_con_email_y_contrasena(): void
    {
        $usuario = Usuario::factory()->create([
            'email' => 'hogar@ejemplo.com',
            'contrasena' => 'secreto123',
        ]);

        $login = $this->withHeaders(['Referer' => 'http://localhost'])
            ->postJson('/api/login', [
                'email' => 'hogar@ejemplo.com',
                'contrasena' => 'secreto123',
            ]);

        $login->assertOk()
            ->assertJsonPath('usuario.email', 'hogar@ejemplo.com')
            ->assertJsonMissingPath('usuario.contrasena');

        $this->withHeaders(['Referer' => 'http://localhost'])
            ->getJson('/api/usuario')
            ->assertOk()
            ->assertJsonPath('usuario.id', $usuario->id);

        $this->withHeaders(['Referer' => 'http://localhost'])
            ->postJson('/api/logout')
            ->assertOk();

        $this->app['auth']->forgetGuards();

        $this->withHeaders(['Referer' => 'http://localhost'])
            ->getJson('/api/usuario')
            ->assertUnauthorized();
    }

    public function test_login_fallido_devuelve_error_de_validacion_y_limita_intentos(): void
    {
        Usuario::factory()->create([
            'email' => 'hogar@ejemplo.com',
            'contrasena' => 'secreto123',
        ]);

        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/login', [
                'email' => 'hogar@ejemplo.com',
                'contrasena' => 'incorrecta',
            ])->assertUnprocessable();
        }

        $this->postJson('/api/login', [
            'email' => 'hogar@ejemplo.com',
            'contrasena' => 'incorrecta',
        ])->assertStatus(429);
    }
}

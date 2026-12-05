<?php

use App\Models\Usuario;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('usuario:crear {--nombre=} {--email=} {--contrasena=}', function () {
    $nombre = $this->option('nombre') ?: $this->ask('Nombre del usuario');
    $email = $this->option('email') ?: $this->ask('Email');
    $contrasena = $this->option('contrasena') ?: $this->secret('Contrasena (min. 8 caracteres)');

    if (! filter_var($email, FILTER_VALIDATE_EMAIL) || strlen((string) $contrasena) < 8) {
        $this->error('Email invalido o contrasena inferior a 8 caracteres.');

        return 1;
    }

    $usuario = Usuario::updateOrCreate(
        ['email' => $email],
        ['nombre' => $nombre, 'contrasena' => $contrasena]
    );

    $this->info("Usuario listo: {$usuario->nombre} ({$usuario->email})");

    return 0;
})->purpose('Crea o actualiza un usuario autorizado para la aplicacion');

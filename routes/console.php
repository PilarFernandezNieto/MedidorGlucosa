<?php

use App\Models\User;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('user:crear {--name=} {--email=} {--password=}', function () {
    $name = $this->option('name') ?: $this->ask('Nombre del usuario');
    $email = $this->option('email') ?: $this->ask('Email');
    $password = $this->option('password') ?: $this->secret('Contraseña (min. 8 caracteres)');

    if (! filter_var($email, FILTER_VALIDATE_EMAIL) || strlen((string) $password) < 8) {
        $this->error('Email invalido o contraseña inferior a 8 caracteres.');

        return 1;
    }

    $user = User::updateOrCreate(
        ['email' => $email],
        ['name' => $name, 'password' => $password]
    );

    $this->info("Usuario listo: {$user->name} ({$user->email})");

    return 0;
})->purpose('Crea o actualiza un usuario autorizado para la aplicacion');

<?php

namespace Database\Seeders;

use App\Models\Usuario;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        Usuario::firstOrCreate(
            ['email' => 'casa@mediciones.local'],
            [
                'nombre' => 'Usuario Casa',
                'contrasena' => 'cambiar123',
            ]
        );
    }
}

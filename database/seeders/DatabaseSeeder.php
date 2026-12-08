<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::firstOrCreate(
            ['email' => 'casa@mediciones.local'],
            [
                'name' => 'Usuario Casa',
                'password' => 'cambiar123',
            ]
        );
    }
}

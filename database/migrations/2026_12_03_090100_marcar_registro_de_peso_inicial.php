<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Marca qué registro de peso es el peso inicial de la ficha, para mantenerlos sincronizados
 * y que la evolución del peso empiece siempre por él.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('registros_peso', function (Blueprint $table) {
            $table->boolean('es_inicial')->default(false)->after('observaciones');
        });

        // Datos existentes: el registro más antiguo de cada gato es el que creó la ficha.
        foreach (DB::table('gatos')->pluck('id') as $gatoId) {
            $primero = DB::table('registros_peso')
                ->where('gato_id', $gatoId)
                ->orderBy('fecha')
                ->orderBy('id')
                ->value('id');

            if ($primero) {
                DB::table('registros_peso')->where('id', $primero)->update(['es_inicial' => true]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('registros_peso', function (Blueprint $table) {
            $table->dropColumn('es_inicial');
        });
    }
};

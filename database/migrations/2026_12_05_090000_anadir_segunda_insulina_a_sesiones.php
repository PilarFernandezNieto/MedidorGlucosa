<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * La insulina se administra dos veces al día. La segunda puesta usa la misma insulina y dosis
 * que la primera (pauta del veterinario), así que solo hace falta su hora real.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sesiones_glucosa', function (Blueprint $table) {
            $table->dateTime('fecha_hora_segunda_insulina')->nullable()->after('fecha_hora_insulina');
        });
    }

    public function down(): void
    {
        Schema::table('sesiones_glucosa', function (Blueprint $table) {
            $table->dropColumn('fecha_hora_segunda_insulina');
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * El valor de glucosa se guarda como texto para conservar exactamente
 * lo que muestra el glucómetro (p. ej. "5.0" en mmol/L, que como decimal se perdería).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('mediciones_glucosa', function (Blueprint $table) {
            $table->string('valor', 10)->change();
        });
    }

    public function down(): void
    {
        Schema::table('mediciones_glucosa', function (Blueprint $table) {
            $table->decimal('valor', 6, 2)->change();
        });
    }
};

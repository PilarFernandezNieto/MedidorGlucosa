<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gatos', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 100);
            $table->date('fecha_nacimiento')->nullable();
            $table->decimal('peso_inicial', 5, 2);
            $table->string('insulina_actual', 100);
            $table->decimal('dosis_actual', 5, 2);
            $table->string('unidad_glucosa', 10)->default('mg/dL');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gatos');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sesiones_glucosa', function (Blueprint $table) {
            $table->id();
            $table->foreignId('gato_id')->constrained('gatos')->cascadeOnDelete();
            $table->date('fecha_sesion');
            $table->dateTime('fecha_hora_insulina')->nullable();
            $table->string('nombre_insulina', 100);
            $table->decimal('dosis_insulina', 5, 2);
            $table->string('unidad_glucosa', 10);
            $table->text('observaciones')->nullable();
            $table->timestamps();

            $table->index(['gato_id', 'fecha_sesion']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sesiones_glucosa');
    }
};

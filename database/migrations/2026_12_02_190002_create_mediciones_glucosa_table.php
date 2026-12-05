<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mediciones_glucosa', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sesion_glucosa_id')->constrained('sesiones_glucosa')->cascadeOnDelete();
            $table->unsignedTinyInteger('orden');
            $table->decimal('valor', 6, 2);
            $table->dateTime('fecha_hora_medicion');
            $table->timestamps();

            $table->unique(['sesion_glucosa_id', 'orden']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mediciones_glucosa');
    }
};

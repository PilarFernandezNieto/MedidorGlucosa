<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('registros_peso', function (Blueprint $table) {
            $table->id();
            $table->foreignId('gato_id')->constrained('gatos')->cascadeOnDelete();
            $table->date('fecha');
            $table->decimal('peso_kg', 5, 2);
            $table->text('observaciones')->nullable();
            $table->timestamps();

            $table->index(['gato_id', 'fecha']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('registros_peso');
    }
};

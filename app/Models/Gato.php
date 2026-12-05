<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Gato extends Model
{
    protected $table = 'gatos';

    protected $fillable = [
        'nombre',
        'fecha_nacimiento',
        'peso_inicial',
        'insulina_actual',
        'dosis_actual',
        'unidad_glucosa',
    ];

    protected function casts(): array
    {
        return [
            'fecha_nacimiento' => 'date:Y-m-d',
            'peso_inicial' => 'float',
            'dosis_actual' => 'float',
        ];
    }

    public function sesionesGlucosa(): HasMany
    {
        return $this->hasMany(SesionGlucosa::class, 'gato_id');
    }

    public function registrosPeso(): HasMany
    {
        return $this->hasMany(RegistroPeso::class, 'gato_id');
    }

    /** Registro de peso creado con la ficha: el punto de partida de la evolución del peso. */
    public function registroPesoInicial(): HasOne
    {
        return $this->hasOne(RegistroPeso::class, 'gato_id')->where('es_inicial', true);
    }
}

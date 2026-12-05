<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SesionGlucosa extends Model
{
    protected $table = 'sesiones_glucosa';

    protected $fillable = [
        'gato_id',
        'fecha_sesion',
        'fecha_hora_insulina',
        'fecha_hora_segunda_insulina',
        'nombre_insulina',
        'dosis_insulina',
        'unidad_glucosa',
        'observaciones',
    ];

    protected $appends = [
        'hora_prevista_segunda',
        'hora_prevista_tercera',
    ];

    protected function casts(): array
    {
        return [
            'fecha_sesion' => 'date:Y-m-d',
            'fecha_hora_insulina' => 'datetime',
            'fecha_hora_segunda_insulina' => 'datetime',
            'dosis_insulina' => 'float',
        ];
    }

    public function gato(): BelongsTo
    {
        return $this->belongsTo(Gato::class, 'gato_id');
    }

    public function mediciones(): HasMany
    {
        return $this->hasMany(MedicionGlucosa::class, 'sesion_glucosa_id')->orderBy('orden');
    }

    public function getHoraPrevistaSegundaAttribute(): ?string
    {
        return $this->fecha_hora_insulina?->copy()->addHours(6)->toIso8601String();
    }

    public function getHoraPrevistaTerceraAttribute(): ?string
    {
        return $this->fecha_hora_insulina?->copy()->addHours(12)->toIso8601String();
    }
}

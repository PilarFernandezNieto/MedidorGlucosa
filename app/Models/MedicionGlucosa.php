<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MedicionGlucosa extends Model
{
    protected $table = 'mediciones_glucosa';

    protected $fillable = [
        'sesion_glucosa_id',
        'orden',
        'valor',
        'fecha_hora_medicion',
    ];

    protected function casts(): array
    {
        return [
            'orden' => 'integer',
            'fecha_hora_medicion' => 'datetime',
        ];
    }

    public function sesion(): BelongsTo
    {
        return $this->belongsTo(SesionGlucosa::class, 'sesion_glucosa_id');
    }
}

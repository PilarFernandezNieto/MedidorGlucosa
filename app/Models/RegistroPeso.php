<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RegistroPeso extends Model
{
    protected $table = 'registros_peso';

    protected $fillable = [
        'gato_id',
        'fecha',
        'peso_kg',
        'observaciones',
        'es_inicial',
    ];

    protected $attributes = [
        'es_inicial' => false,
    ];

    protected function casts(): array
    {
        return [
            'fecha' => 'date:Y-m-d',
            'peso_kg' => 'float',
            'es_inicial' => 'boolean',
        ];
    }

    public function gato(): BelongsTo
    {
        return $this->belongsTo(Gato::class, 'gato_id');
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Animal extends Model
{
    protected $table = 'animais';

    protected $fillable = [
        'corrida_id',
        'chave',
        'nome',
    ];

    protected $casts = [
        'chave' => 'integer',
    ];

    public function corrida()
    {
        return $this->belongsTo(Corrida::class);
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Corrida extends Model
{
    protected $fillable = [
        'nome',
        'data',
        'taxa',
    ];

    protected $casts = [
        'data' => 'datetime',
        'taxa' => 'decimal:2',
    ];

    public function apostas()
    {
        return $this->hasMany(Aposta::class);
    }

    public function apostadores()
    {
        return $this->hasMany(Apostador::class);
    }

    public function animais()
    {
        return $this->hasMany(Animal::class)->orderBy('rodada')->orderBy('id');
    }

    /**
     * Retorna o apostador da corrida com esse nome, cadastrando-o se ainda não existir.
     * Diferenças de maiúsculas/minúsculas não criam um novo apostador.
     */
    public function apostadorPorNome(string $nome): Apostador
    {
        $apostadores = $this->apostadores()->get();

        return $apostadores->firstWhere('nome', '===', $nome)
            ?? $apostadores->first(fn ($a) => mb_strtolower($a->nome) === mb_strtolower($nome))
            ?? $this->apostadores()->create(['nome' => $nome]);
    }
}

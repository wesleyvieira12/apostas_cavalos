<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * O animal pertence a uma chave; a rodada é informada apenas na aposta.
     */
    public function up(): void
    {
        Schema::table('animais', function (Blueprint $table) {
            $table->dropIndex(['corrida_id', 'rodada']);
        });

        Schema::table('animais', function (Blueprint $table) {
            $table->renameColumn('rodada', 'chave');
        });

        Schema::table('animais', function (Blueprint $table) {
            $table->index(['corrida_id', 'chave']);
        });

        // Animais gerados a partir de apostas antigas (identificadas só por número) receberam a
        // rodada da aposta, que não é a chave: usa o próprio número. São os que têm aposta mais
        // antiga que o cadastro do animal.
        foreach (DB::table('animais')->orderBy('id')->get() as $animal) {
            if (! ctype_digit($animal->nome)) {
                continue;
            }

            $geradoDeAposta = DB::table('apostas')
                ->where('corrida_id', $animal->corrida_id)
                ->where('animal', $animal->nome)
                ->where('created_at', '<', $animal->created_at)
                ->exists();

            if ($geradoDeAposta) {
                DB::table('animais')->where('id', $animal->id)->update(['chave' => max(1, (int) $animal->nome)]);
            }
        }

        // O mesmo animal podia estar cadastrado em várias rodadas; agora é um só por corrida.
        // As apostas guardam o nome do animal, então não são afetadas.
        $manter = DB::table('animais')->selectRaw('min(id) as id')->groupBy('corrida_id', 'nome')->pluck('id')->flip();
        DB::table('animais')->pluck('id')
            ->reject(fn ($id) => $manter->has($id))
            ->each(fn ($id) => DB::table('animais')->where('id', $id)->delete());
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('animais', function (Blueprint $table) {
            $table->dropIndex(['corrida_id', 'chave']);
        });

        Schema::table('animais', function (Blueprint $table) {
            $table->renameColumn('chave', 'rodada');
        });

        Schema::table('animais', function (Blueprint $table) {
            $table->index(['corrida_id', 'rodada']);
        });
    }
};

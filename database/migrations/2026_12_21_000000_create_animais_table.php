<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('animais', function (Blueprint $table) {
            $table->id();
            $table->foreignId('corrida_id')
                ->constrained('corridas')
                ->cascadeOnDelete();
            $table->integer('rodada');
            $table->string('nome');
            $table->timestamps();

            $table->index(['corrida_id', 'rodada']);
        });

        // O animal da aposta era um número; agora é o nome do animal cadastrado
        Schema::table('apostas', function (Blueprint $table) {
            $table->string('animal')->change();
        });

        // Cadastra os animais das apostas já existentes, para que continuem editáveis
        $agora = now();
        DB::table('apostas')
            ->select('corrida_id', 'rodada', 'animal')
            ->distinct()
            ->orderBy('corrida_id')->orderBy('rodada')->orderBy('animal')
            ->get()
            ->each(fn ($aposta) => DB::table('animais')->insert([
                'corrida_id' => $aposta->corrida_id,
                'rodada' => $aposta->rodada,
                'nome' => (string) $aposta->animal,
                'created_at' => $agora,
                'updated_at' => $agora,
            ]));
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('apostas', function (Blueprint $table) {
            $table->integer('animal')->change();
        });

        Schema::dropIfExists('animais');
    }
};

<?php

use App\Models\Aposta;
use App\Models\Apostador;
use App\Models\Corrida;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function corridaComAnimais(array $animais): Corrida
{
    $corrida = Corrida::create(['nome' => 'GP', 'data' => '2026-01-01 10:00', 'taxa' => 10]);
    $corrida->animais()->createMany($animais);

    return $corrida;
}

function dadosCorrida(array $animais): array
{
    return ['nome' => 'GP', 'data' => '2026-01-01T10:00', 'taxa' => 10, 'animais' => $animais];
}

function apostar($teste, Corrida $corrida, array $dados = [])
{
    return $teste->postJson('/apostas', [
        'corrida_id' => $corrida->id, 'apostador_nome' => 'WESLEY', 'rodada' => 1, 'animal' => 'Raio', 'valor' => 10, ...$dados,
    ]);
}

test('cadastra corrida com animais e ignora linhas em branco', function () {
    $this->post('/corridas', dadosCorrida([
        ['rodada' => 1, 'nome' => 'Raio'],
        ['rodada' => 2, 'nome' => 'Raio'],
        ['rodada' => '', 'nome' => ''],
    ]))->assertSessionHasNoErrors();

    expect(Corrida::first()->animais->map->only(['rodada', 'nome'])->all())
        ->toBe([['rodada' => 1, 'nome' => 'Raio'], ['rodada' => 2, 'nome' => 'Raio']]);
});

test('recusa animal repetido na rodada ou sem rodada', function () {
    $this->post('/corridas', dadosCorrida([['rodada' => 1, 'nome' => 'Raio'], ['rodada' => 1, 'nome' => 'raio']]))
        ->assertSessionHasErrors('animais');
    $this->post('/corridas', dadosCorrida([['rodada' => '', 'nome' => 'Raio']]))
        ->assertSessionHasErrors('animais.0.rodada');

    expect(Corrida::count())->toBe(0);
});

test('aposta cadastra o apostador novo e reaproveita o existente', function () {
    $corrida = corridaComAnimais([['rodada' => 1, 'nome' => 'Raio']]);

    apostar($this, $corrida)->assertCreated();
    apostar($this, $corrida, ['apostador_nome' => 'wesley'])->assertCreated();
    apostar($this, $corrida, ['apostador_nome' => 'Ana'])->assertCreated();

    expect(Apostador::pluck('nome')->all())->toBe(['WESLEY', 'Ana'])
        ->and(Aposta::count())->toBe(3);
    $this->get('/?corrida_id='.$corrida->id)->assertOk()->assertSee('*Animal Raio*');
    $this->get("/relatorios/corrida/{$corrida->id}/todos-apostadores/imprimir")->assertOk()->assertSee('Raio');
});

test('recusa aposta em animal fora da rodada sem criar o apostador', function () {
    $corrida = corridaComAnimais([['rodada' => 1, 'nome' => 'Raio']]);

    apostar($this, $corrida, ['rodada' => 2])->assertJsonValidationErrors('animal');

    expect(Apostador::count())->toBe(0);
});

test('trocar nomes dos animais acompanha as apostas', function () {
    $corrida = corridaComAnimais([['rodada' => 1, 'nome' => 'Raio'], ['rodada' => 1, 'nome' => 'Trovão']]);
    apostar($this, $corrida);
    apostar($this, $corrida, ['animal' => 'Trovão']);
    [$a, $b] = $corrida->animais()->get()->all();

    $this->put("/corridas/{$corrida->id}", dadosCorrida([
        ['id' => $a->id, 'rodada' => 1, 'nome' => 'Trovão'],
        ['id' => $b->id, 'rodada' => 3, 'nome' => 'Raio'],
    ]))->assertSessionHasNoErrors();

    expect(Aposta::orderBy('id')->get()->map->only(['rodada', 'animal'])->all())
        ->toBe([['rodada' => 1, 'animal' => 'Trovão'], ['rodada' => 3, 'animal' => 'Raio']]);
});

test('não remove animal que possui apostas', function () {
    $corrida = corridaComAnimais([['rodada' => 1, 'nome' => 'Raio'], ['rodada' => 1, 'nome' => 'Livre']]);
    apostar($this, $corrida);
    [$raio, $livre] = $corrida->animais()->get()->all();

    $this->put("/corridas/{$corrida->id}", dadosCorrida([['id' => $livre->id, 'rodada' => 1, 'nome' => 'Livre']]))
        ->assertSessionHasErrors('animais');
    expect($corrida->animais()->count())->toBe(2);

    $this->put("/corridas/{$corrida->id}", dadosCorrida([['id' => $raio->id, 'rodada' => 1, 'nome' => 'Raio']]))
        ->assertSessionHasNoErrors();
    expect($corrida->animais()->count())->toBe(1);
});

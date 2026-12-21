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
        ['chave' => 1, 'nome' => 'Raio'],
        ['chave' => 2, 'nome' => 'Trovão'],
        ['chave' => '', 'nome' => ''],
    ]))->assertSessionHasNoErrors();

    expect(Corrida::first()->animais->map->only(['chave', 'nome'])->all())
        ->toBe([['chave' => 1, 'nome' => 'Raio'], ['chave' => 2, 'nome' => 'Trovão']]);
});

test('recusa animal repetido ou sem chave', function () {
    $this->post('/corridas', dadosCorrida([['chave' => 1, 'nome' => 'Raio'], ['chave' => 2, 'nome' => 'raio']]))
        ->assertSessionHasErrors('animais');
    $this->post('/corridas', dadosCorrida([['chave' => '', 'nome' => 'Raio']]))
        ->assertSessionHasErrors('animais.0.chave');

    expect(Corrida::count())->toBe(0);
});

test('aposta cadastra o apostador novo e reaproveita o existente', function () {
    $corrida = corridaComAnimais([['chave' => 1, 'nome' => 'Raio']]);

    apostar($this, $corrida)->assertCreated();
    apostar($this, $corrida, ['apostador_nome' => 'wesley'])->assertCreated();
    apostar($this, $corrida, ['apostador_nome' => 'Ana'])->assertCreated();

    expect(Apostador::pluck('nome')->all())->toBe(['WESLEY', 'Ana'])
        ->and(Aposta::count())->toBe(3);
    $this->get('/?corrida_id='.$corrida->id)->assertOk()->assertSee('*Animal Raio*');
    $this->get("/relatorios/corrida/{$corrida->id}/todos-apostadores/imprimir")->assertOk()->assertSee('Raio');
});

test('recusa aposta em animal fora da corrida sem criar o apostador', function () {
    $corrida = corridaComAnimais([['chave' => 1, 'nome' => 'Raio']]);

    apostar($this, $corrida, ['animal' => 'Outro'])->assertJsonValidationErrors('animal');

    expect(Apostador::count())->toBe(0);
});

test('trocar nomes dos animais acompanha as apostas', function () {
    $corrida = corridaComAnimais([['chave' => 1, 'nome' => 'Raio'], ['chave' => 1, 'nome' => 'Trovão']]);
    apostar($this, $corrida);
    apostar($this, $corrida, ['animal' => 'Trovão', 'rodada' => 7]);
    [$a, $b] = $corrida->animais()->get()->all();

    $this->put("/corridas/{$corrida->id}", dadosCorrida([
        ['id' => $a->id, 'chave' => 1, 'nome' => 'Trovão'],
        ['id' => $b->id, 'chave' => 3, 'nome' => 'Raio'],
    ]))->assertSessionHasNoErrors();

    expect(Aposta::orderBy('id')->get()->map->only(['rodada', 'animal'])->all())
        ->toBe([['rodada' => 1, 'animal' => 'Trovão'], ['rodada' => 7, 'animal' => 'Raio']]);
});

test('não remove animal que possui apostas', function () {
    $corrida = corridaComAnimais([['chave' => 1, 'nome' => 'Raio'], ['chave' => 1, 'nome' => 'Livre']]);
    apostar($this, $corrida);
    [$raio, $livre] = $corrida->animais()->get()->all();

    $this->put("/corridas/{$corrida->id}", dadosCorrida([['id' => $livre->id, 'chave' => 1, 'nome' => 'Livre']]))
        ->assertSessionHasErrors('animais');
    expect($corrida->animais()->count())->toBe(2);

    $this->put("/corridas/{$corrida->id}", dadosCorrida([['id' => $raio->id, 'chave' => 1, 'nome' => 'Raio']]))
        ->assertSessionHasNoErrors();
    expect($corrida->animais()->count())->toBe(1);
});

test('a rodada da aposta é livre e não depende da chave do animal', function () {
    $corrida = corridaComAnimais([['chave' => 1, 'nome' => 'Raio']]);

    apostar($this, $corrida, ['rodada' => 5])->assertCreated();
    apostar($this, $corrida, ['rodada' => ''])->assertJsonValidationErrors('rodada');

    expect(Aposta::pluck('rodada')->all())->toBe([5]);
});

test('edita e exclui uma aposta sem recarregar a página', function () {
    $corrida = corridaComAnimais([['chave' => 1, 'nome' => 'Raio'], ['chave' => 2, 'nome' => 'Trovão']]);
    apostar($this, $corrida);
    $aposta = Aposta::first();

    $this->putJson("/apostas/{$aposta->id}", [
        'corrida_id' => $corrida->id, 'apostador_nome' => 'Ana', 'rodada' => 2, 'animal' => 'Trovão', 'valor' => 5,
    ])->assertOk();
    expect($aposta->refresh()->only(['rodada', 'animal', 'valor']))->toBe(['rodada' => 2, 'animal' => 'Trovão', 'valor' => '5.00'])
        ->and($aposta->apostador->nome)->toBe('Ana');

    $this->deleteJson("/apostas/{$aposta->id}")->assertOk();
    expect(Aposta::count())->toBe(0);
});

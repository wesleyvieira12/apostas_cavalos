<?php

use App\Models\Aposta;
use App\Models\Apostador;
use App\Models\Corrida;
use App\Services\ControlePorCorridaService;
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
    $rodada = $dados['rodada'] ?? 1;
    unset($dados['rodada']);

    return $teste->postJson('/apostas', [
        'corrida_id' => $corrida->id,
        'rodada' => $rodada,
        'apostas' => [['apostador_nome' => 'WESLEY', 'animal' => 'Raio', 'valor' => 10, ...$dados]],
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
    apostar($this, $corrida, ['apostador_nome' => 'wesley', 'rodada' => 2])->assertCreated();
    apostar($this, $corrida, ['apostador_nome' => 'Ana', 'rodada' => 3])->assertCreated();

    expect(Apostador::pluck('nome')->all())->toBe(['WESLEY', 'Ana'])
        ->and(Aposta::count())->toBe(3);
    $this->get('/?corrida_id='.$corrida->id)->assertOk()->assertSee('*Animal Raio*');
    $this->get("/relatorios/corrida/{$corrida->id}/todos-apostadores/imprimir")->assertOk()->assertSee('Raio');
});

test('recusa aposta em animal fora da corrida sem criar o apostador', function () {
    $corrida = corridaComAnimais([['chave' => 1, 'nome' => 'Raio']]);

    apostar($this, $corrida, ['animal' => 'Outro'])->assertJsonValidationErrors('apostas.0.animal');

    expect(Apostador::count())->toBe(0);
});

test('trocar nomes dos animais acompanha as apostas', function () {
    $corrida = corridaComAnimais([['chave' => 1, 'nome' => 'Raio'], ['chave' => 2, 'nome' => 'Trovão']]);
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
    $corrida = corridaComAnimais([['chave' => 1, 'nome' => 'Raio'], ['chave' => 2, 'nome' => 'Livre']]);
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

test('salva a rodada inteira de uma vez', function () {
    $corrida = corridaComAnimais([['chave' => 1, 'nome' => 'Raio'], ['chave' => 2, 'nome' => 'Trovão'], ['chave' => 3, 'nome' => 'Cometa']]);
    $salvar = fn (array $apostas) => $this->postJson('/apostas', ['corrida_id' => $corrida->id, 'rodada' => 1, 'apostas' => $apostas]);

    $salvar([
        ['animal' => 'Raio', 'apostador_nome' => 'Ana', 'valor' => 10],
        ['animal' => 'Trovão', 'apostador_nome' => 'ana', 'lo' => 5],
        ['animal' => 'Cometa', 'apostador_nome' => '', 'valor' => ''],
    ])->assertCreated();
    expect(Aposta::count())->toBe(2)->and(Apostador::count())->toBe(1);

    // Reabrir e salvar de novo atualiza em vez de duplicar
    $raio = Aposta::firstWhere('animal', 'Raio');
    $salvar([
        ['id' => $raio->id, 'animal' => 'Raio', 'apostador_nome' => 'Bruno', 'valor' => 20],
        ['animal' => 'Cometa', 'apostador_nome' => 'Ana', 'valor' => 1],
    ])->assertCreated();
    expect(Aposta::count())->toBe(3)->and($raio->refresh()->apostador->nome)->toBe('Bruno');

    // Valor sem apostador e rodada vazia são recusados
    $salvar([['id' => $raio->id, 'animal' => 'Raio', 'apostador_nome' => '']])->assertJsonValidationErrors('apostas.0.apostador_nome');
    $salvar([['animal' => 'Raio', 'apostador_nome' => '', 'valor' => 5]])->assertJsonValidationErrors('apostas.0.apostador_nome');
    $salvar([['animal' => 'Raio', 'apostador_nome' => '']])->assertJsonValidationErrors('apostas');
});

test('aceita várias apostas no mesmo animal na mesma rodada e rateia o prêmio', function () {
    $corrida = corridaComAnimais([['chave' => 1, 'nome' => 'Raio'], ['chave' => 2, 'nome' => 'Trovão']]);

    $this->postJson('/apostas', ['corrida_id' => $corrida->id, 'rodada' => 1, 'apostas' => [
        ['animal' => 'Raio', 'apostador_nome' => 'Ana', 'valor' => 30],
        ['animal' => 'Raio', 'apostador_nome' => 'Bruno', 'valor' => 10],
        ['animal' => 'Raio', 'apostador_nome' => 'Ana', 'valor' => 5, 'lo' => 5],
        ['animal' => 'Trovão', 'apostador_nome' => 'Bruno', 'valor' => 50],
    ]])->assertCreated();
    expect(Aposta::where('animal', 'Raio')->count())->toBe(3);

    // R$ 100 menos 10% de taxa: Ana tem 40 dos 50 apostados no Raio
    $premios = collect(app(ControlePorCorridaService::class)->processarCorrida($corrida))
        ->mapWithKeys(fn ($a) => [$a['apostador']['nome'] => $a['premios_por_animal']['Raio']]);
    expect($premios['Ana'])->toEqualWithDelta(72, 0.001)->and($premios['Bruno'])->toEqualWithDelta(18, 0.001);

    // Uma rodada já salva aceita novas apostas, sem mexer nas anteriores
    apostar($this, $corrida, ['apostador_nome' => 'Carla'])->assertCreated();
    expect(Aposta::where('rodada', 1)->where('animal', 'Raio')->count())->toBe(4);

    // Editar uma aposta para um animal que já tem outras também é permitido
    $trovao = Aposta::firstWhere('animal', 'Trovão');
    $this->putJson("/apostas/{$trovao->id}", [
        'corrida_id' => $corrida->id, 'apostador_nome' => 'Ana', 'rodada' => 1, 'animal' => 'Raio', 'valor' => 3,
    ])->assertOk();
});

test('recusa chaves iguais na mesma corrida ao cadastrar e ao editar', function () {
    $this->post('/corridas', dadosCorrida([['chave' => 1, 'nome' => 'Raio'], ['chave' => '1', 'nome' => 'Trovão']]))
        ->assertSessionHasErrors('animais');
    expect(Corrida::count())->toBe(0);

    $corrida = corridaComAnimais([['chave' => 1, 'nome' => 'Raio'], ['chave' => 2, 'nome' => 'Trovão']]);
    [$a, $b] = $corrida->animais()->get()->all();
    $editar = fn ($chaveA, $chaveB) => $this->put("/corridas/{$corrida->id}", dadosCorrida([
        ['id' => $a->id, 'chave' => $chaveA, 'nome' => 'Raio'],
        ['id' => $b->id, 'chave' => $chaveB, 'nome' => 'Trovão'],
    ]));

    $editar(1, 1)->assertSessionHasErrors('animais');
    $editar(2, 1)->assertSessionHasNoErrors();
    expect($a->refresh()->chave)->toBe(2)->and($b->refresh()->chave)->toBe(1);

    // A mesma chave pode existir em outra corrida
    $this->post('/corridas', dadosCorrida([['chave' => 1, 'nome' => 'Raio']]))->assertSessionHasNoErrors();
});

test('mostra o total apostado em cada animal somando todas as rodadas', function () {
    $corrida = corridaComAnimais([
        ['chave' => 1, 'nome' => 'Raio'],
        ['chave' => 2, 'nome' => 'Trovão'],
        ['chave' => 3, 'nome' => 'Vento'],
    ]);
    apostar($this, $corrida, ['rodada' => 1, 'valor' => 1000, 'lo' => 5])->assertCreated();
    apostar($this, $corrida, ['rodada' => 2, 'valor' => 20.5])->assertCreated();
    apostar($this, $corrida, ['rodada' => 2, 'animal' => 'Trovão', 'valor' => 7])->assertCreated();

    $this->get('/?corrida_id='.$corrida->id)->assertOk()->assertSeeTextInOrder([
        'Total Apostado por Animal',
        'Raio', 'R$ 1.025,50',
        'Trovão', 'R$ 7,00',
        'Vento', 'R$ 0,00',
        'Total Geral', 'R$ 1.032,50',
        'Lista de valores a pagar',
    ]);
});

<?php

namespace App\Http\Controllers;

use App\Models\Corrida;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CorridaController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $search = $request->get('search');
        $corridaId = $request->get('corrida_id');
        
        $corridas = Corrida::with('animais')->when($search, function ($query, $search) {
            return $query->where('nome', 'like', '%' . $search . '%');
        })
        ->orderBy('data', 'desc')
        ->paginate(10);

        $corridaSelecionada = null;
        $apostadores = collect();
        
        if ($corridaId) {
            $corridaSelecionada = Corrida::with(['apostas.apostador', 'animais'])->find($corridaId);
            $apostadores = $corridaSelecionada->apostadores()->orderBy('nome')->get();
        }

        return view('welcome', compact('corridas', 'search', 'corridaSelecionada', 'apostadores'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        [$dados, $animais] = $this->validar($request);

        DB::transaction(function () use ($dados, $animais) {
            Corrida::create($dados)->animais()->createMany($animais);
        });

        return redirect()->route('home')->with('success', 'Corrida criada com sucesso!');
    }

    /**
     * Display the specified resource.
     */
    public function show(Corrida $corrida)
    {
        $corrida->load(['apostas.apostador']);
        $apostadores = \App\Models\Apostador::orderBy('nome')->get();
        return view('corridas.show', compact('corrida', 'apostadores'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Corrida $corrida)
    {
        // A edição é feita via modal na página principal
        return redirect()->route('home');
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Corrida $corrida)
    {
        [$dados, $animais] = $this->validar($request);

        DB::transaction(function () use ($request, $corrida, $dados, $animais) {
            $corrida->update($dados);

            if ($request->has('animais')) {
                $this->sincronizarAnimais($corrida, $animais);
            }
        });

        return redirect()->back()->with('success', 'Corrida atualizada com sucesso!');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Corrida $corrida)
    {
        $corrida->delete();
        return redirect()->route('home')->with('success', 'Corrida deletada com sucesso!');
    }

    /**
     * @return array{0: array, 1: array} Dados da corrida e lista de animais (sem as linhas em branco)
     */
    private function validar(Request $request): array
    {
        $dados = $request->validate([
            'nome' => 'required|string|max:255',
            'data' => 'required|date',
            'taxa' => 'required|numeric|min:0|max:100',
            'animais' => 'nullable|array',
            'animais.*.id' => 'nullable|integer',
            'animais.*.chave' => 'nullable|required_with:animais.*.nome|integer|min:1',
            'animais.*.nome' => 'nullable|required_with:animais.*.chave|string|max:255',
        ], [
            'animais.*.chave.required_with' => 'Informe a chave de cada animal.',
            'animais.*.chave.integer' => 'A chave do animal deve ser um número inteiro.',
            'animais.*.chave.min' => 'A chave do animal deve ser no mínimo 1.',
            'animais.*.nome.required_with' => 'Informe o nome de cada animal.',
        ]);

        $animais = collect($dados['animais'] ?? [])->filter(fn ($a) => filled($a['nome'] ?? null))->values();
        unset($dados['animais']);

        $repetido = $animais->duplicates(fn ($a) => mb_strtolower($a['nome']))->keys()->first();
        if ($repetido !== null) {
            $animal = $animais[$repetido];
            throw ValidationException::withMessages([
                'animais' => "O animal \"{$animal['nome']}\" está repetido.",
            ]);
        }

        $chaveRepetida = $animais->map(fn ($a) => (int) $a['chave'])->duplicates()->first();
        if ($chaveRepetida !== null) {
            throw ValidationException::withMessages([
                'animais' => "A chave {$chaveRepetida} está repetida. Cada animal precisa de uma chave diferente.",
            ]);
        }

        return [$dados, $animais->all()];
    }

    /**
     * Atualiza os animais da corrida, levando as alterações de nome para as apostas já feitas.
     */
    private function sincronizarAnimais(Corrida $corrida, array $animais): void
    {
        $existentes = $corrida->animais()->get()->keyBy('id');

        // Levantado antes de qualquer alteração, para que trocas de nome entre animais não se misturem
        $apostasPorAnimal = [];
        foreach ($existentes as $animal) {
            $apostasPorAnimal[$animal->id] = $corrida->apostas()
                ->where('animal', $animal->nome)
                ->pluck('id');
        }

        $mantidos = array_filter(array_column($animais, 'id'));

        foreach ($existentes->whereNotIn('id', $mantidos) as $animal) {
            if ($apostasPorAnimal[$animal->id]->isNotEmpty()) {
                throw ValidationException::withMessages([
                    'animais' => "O animal \"{$animal->nome}\" (chave {$animal->chave}) possui apostas e não pode ser removido.",
                ]);
            }
            $animal->delete();
        }

        foreach ($animais as $dados) {
            $valores = ['chave' => (int) $dados['chave'], 'nome' => $dados['nome']];
            $animal = $existentes->firstWhere('id', $dados['id'] ?? null);

            if (! $animal) {
                $corrida->animais()->create($valores);

                continue;
            }

            $animal->fill($valores);
            if ($animal->isDirty()) {
                $animal->save();
                $corrida->apostas()
                    ->whereIn('id', $apostasPorAnimal[$animal->id])
                    ->update(['animal' => $animal->nome]);
            }
        }
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\Aposta;
use App\Models\Corrida;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ApostaController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        //
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Salva as apostas de uma rodada: no máximo uma por animal da corrida.
     * Linhas em branco são ignoradas; linhas com id atualizam a aposta existente.
     */
    public function store(Request $request)
    {
        $corridaId = $request->input('corrida_id');

        $validated = $request->validate([
            'corrida_id' => 'required|exists:corridas,id',
            'rodada' => 'required|integer|min:1',
            'apostas' => 'required|array',
            'apostas.*.id' => [
                'nullable',
                'integer',
                Rule::exists('apostas', 'id')
                    ->where('corrida_id', $corridaId)
                    ->where('rodada', $request->input('rodada')),
            ],
            'apostas.*.animal' => [
                'required',
                'string',
                'distinct:strict',
                Rule::exists('animais', 'nome')->where('corrida_id', $corridaId),
            ],
            'apostas.*.apostador_nome' => 'nullable|required_with:apostas.*.id,apostas.*.valor,apostas.*.lo|string|max:255',
            'apostas.*.valor' => 'nullable|numeric|min:0',
            'apostas.*.lo' => 'nullable|numeric|min:0',
        ], [
            'rodada.required' => 'Informe a rodada.',
            'rodada.integer' => 'A rodada deve ser um número inteiro.',
            'rodada.min' => 'A rodada deve ser no mínimo 1.',
            'apostas.*.id.exists' => 'Uma das apostas foi alterada ou excluída. Feche e abra a rodada novamente.',
            'apostas.*.animal.exists' => 'Um dos animais não está mais cadastrado nesta corrida.',
            'apostas.*.animal.distinct' => 'Cada animal só pode ter uma aposta por rodada.',
            'apostas.*.apostador_nome.required_with' => 'Informe o apostador em todas as linhas com aposta. Para apagar uma aposta, use Excluir.',
        ]);

        $apostas = collect($validated['apostas'])->filter(fn ($a) => filled($a['apostador_nome'] ?? null));

        if ($apostas->isEmpty()) {
            throw ValidationException::withMessages(['apostas' => 'Preencha o apostador de pelo menos um animal.']);
        }

        DB::transaction(function () use ($validated, $apostas) {
            foreach ($apostas as $aposta) {
                $id = $aposta['id'] ?? null;

                if (! $id) {
                    $this->garantirAnimalLivre($validated['corrida_id'], $validated['rodada'], $aposta['animal']);
                }

                $dados = $this->dadosAposta([
                    'corrida_id' => $validated['corrida_id'],
                    'rodada' => $validated['rodada'],
                    'animal' => $aposta['animal'],
                    'apostador_nome' => $aposta['apostador_nome'],
                    'valor' => $aposta['valor'] ?? null,
                    'lo' => $aposta['lo'] ?? null,
                ]);

                $id ? Aposta::findOrFail($id)->update($dados) : Aposta::create($dados);
            }
        });

        if ($request->wantsJson()) {
            return response()->json(['success' => true], 201);
        }

        return redirect()->route('home', ['corrida_id' => $validated['corrida_id']])->with('success', 'Rodada salva com sucesso!');
    }

    /**
     * Display the specified resource.
     */
    public function show(Aposta $aposta)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Aposta $aposta)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Aposta $aposta)
    {
        $validated = $this->validar($request);

        // Só confere ao trocar de rodada ou animal, para que apostas antigas repetidas continuem editáveis
        if ((int) $validated['rodada'] !== (int) $aposta->rodada || $validated['animal'] !== $aposta->animal) {
            $this->garantirAnimalLivre($validated['corrida_id'], $validated['rodada'], $validated['animal']);
        }

        DB::transaction(fn () => $aposta->update($this->dadosAposta($validated)));

        if ($request->wantsJson()) {
            return response()->json(['success' => true]);
        }

        return redirect()->route('home', ['corrida_id' => $validated['corrida_id']])->with('success', 'Aposta atualizada com sucesso!');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request, Aposta $aposta)
    {
        $aposta->delete();

        if ($request->wantsJson()) {
            return response()->json(['success' => true]);
        }

        return redirect()->route('home', ['corrida_id' => $aposta->corrida_id])->with('success', 'Aposta deletada com sucesso!');
    }

    /**
     * Cada animal recebe uma única aposta por rodada.
     */
    private function garantirAnimalLivre($corridaId, $rodada, string $animal): void
    {
        $ocupado = Aposta::where('corrida_id', $corridaId)
            ->where('rodada', $rodada)
            ->where('animal', $animal)
            ->exists();

        if ($ocupado) {
            throw ValidationException::withMessages([
                'animal' => "O animal \"{$animal}\" já tem aposta na rodada {$rodada}.",
            ]);
        }
    }

    private function validar(Request $request): array
    {
        return $request->validate([
            'apostador_nome' => 'required|string|max:255',
            'corrida_id' => 'required|exists:corridas,id',
            'rodada' => 'required|integer|min:1',
            'animal' => [
                'required',
                'string',
                Rule::exists('animais', 'nome')
                    ->where('corrida_id', $request->input('corrida_id')),
            ],
            'valor' => 'nullable|numeric|min:0',
            'lo' => 'nullable|numeric|min:0',
        ], [
            'apostador_nome.required' => 'Informe o nome do apostador.',
            'rodada.required' => 'Informe a rodada.',
            'animal.required' => 'Selecione o animal.',
            'animal.exists' => 'Este animal não está cadastrado nesta corrida.',
        ]);
    }

    /**
     * Troca o nome digitado pelo apostador correspondente (cadastrando-o se for novo).
     */
    private function dadosAposta(array $validated): array
    {
        $apostador = Corrida::findOrFail($validated['corrida_id'])
            ->apostadorPorNome($validated['apostador_nome']);

        unset($validated['apostador_nome']);

        return [...$validated, 'apostador_id' => $apostador->id];
    }
}

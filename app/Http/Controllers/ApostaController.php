<?php

namespace App\Http\Controllers;

use App\Models\Aposta;
use App\Models\Corrida;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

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
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $this->validar($request);

        DB::transaction(fn () => Aposta::create($this->dadosAposta($validated)));

        if ($request->wantsJson()) {
            return response()->json(['success' => true], 201);
        }

        return redirect()->route('home', ['corrida_id' => $validated['corrida_id']])->with('success', 'Aposta criada com sucesso!');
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

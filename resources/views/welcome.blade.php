<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ config('app.name', 'Laravel') }}</title>

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600" rel="stylesheet" />

    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @else
    <script src="https://cdn.tailwindcss.com"></script>
    @endif
</head>

<body class="bg-gray-50 dark:bg-gray-900 min-h-screen">
    <div class="container mx-auto px-4 py-8 max-w-7xl">
        @php
            $appVersion = config('nativephp.version', '0.0.0');
        @endphp

        <!-- Header -->
        <div class="mb-8 flex flex-col sm:flex-row sm:items-start sm:justify-between gap-3">
            <div>
                <h1 class="text-3xl font-bold text-gray-900 dark:text-white mb-2">Sistema de Apostas em Corridas</h1>
                <p class="text-gray-600 dark:text-gray-400">Gerencie corridas, apostadores e apostas</p>
            </div>
            <div class="shrink-0 text-sm text-gray-500 dark:text-gray-400 sm:text-right">
                <span class="inline-flex items-center gap-2 rounded-lg border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 px-3 py-1.5">
                    Versão
                    <strong id="app-version-label" class="text-gray-900 dark:text-white font-semibold">{{ $appVersion }}</strong>
                </span>
            </div>
        </div>

        <!-- Aviso: atualização instalada automaticamente -->
        <div id="banner-update-installed" class="hidden mb-6 bg-emerald-50 border border-emerald-300 text-emerald-800 dark:bg-emerald-900/30 dark:border-emerald-700 dark:text-emerald-200 px-4 py-3 rounded-lg" role="status">
            <div class="flex items-start justify-between gap-4">
                <div>
                    <p class="font-semibold">Atualização instalada com sucesso</p>
                    <p class="text-sm mt-1">O sistema foi atualizado automaticamente para a versão <strong id="banner-installed-version"></strong>.</p>
                </div>
                <button type="button" onclick="fecharBanner('banner-update-installed')" class="text-emerald-700 dark:text-emerald-300 hover:underline text-sm shrink-0">Fechar</button>
            </div>
        </div>

        <!-- Aviso: baixando atualização -->
        <div id="banner-update-downloading" class="hidden mb-6 bg-sky-50 border border-sky-300 text-sky-800 dark:bg-sky-900/30 dark:border-sky-700 dark:text-sky-200 px-4 py-3 rounded-lg" role="status">
            <p class="font-semibold">Baixando atualização…</p>
            <p class="text-sm mt-1">Progresso: <strong id="banner-download-percent">0</strong>%</p>
            <div class="mt-2 h-2 rounded bg-sky-100 dark:bg-sky-950 overflow-hidden">
                <div id="banner-download-bar" class="h-full bg-sky-500 transition-all duration-300" style="width: 0%"></div>
            </div>
        </div>

        <!-- Aviso: atualização pronta para instalar -->
        <div id="banner-update-ready" class="hidden mb-6 bg-amber-50 border border-amber-300 text-amber-900 dark:bg-amber-900/30 dark:border-amber-700 dark:text-amber-100 px-4 py-3 rounded-lg" role="status">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div>
                    <p class="font-semibold">Nova versão pronta para instalar</p>
                    <p class="text-sm mt-1">A versão <strong id="banner-ready-version"></strong> já foi baixada e será instalada sozinha quando o aplicativo for fechado. Se preferir, reinicie agora.</p>
                </div>
                <button
                    type="button"
                    id="btn-reiniciar-atualizar"
                    onclick="reiniciarParaAtualizar()"
                    class="px-4 py-2 bg-amber-600 hover:bg-amber-700 text-white rounded-lg font-medium transition-colors shrink-0">
                    Reiniciar agora
                </button>
            </div>
        </div>

        @if(session('success'))
        <div class="mb-6 bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded relative" role="alert">
            <span class="block sm:inline">{{ session('success') }}</span>
        </div>
        @endif

        @if($errors->any())
        <div class="mb-6 bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative" role="alert">
            <ul class="list-disc list-inside">
                @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
        @endif

        @if(!$corridaSelecionada)
        <!-- Lista de Corridas -->
        <div class="bg-white dark:bg-gray-800 rounded-lg shadow-md p-6">
            <!-- Barra de busca e botão cadastrar -->
            <div class="flex flex-col md:flex-row gap-4 mb-6">
                <form method="GET" action="{{ route('home') }}" class="flex-1">
                    <div class="relative">
                        <input
                            type="text"
                            name="search"
                            value="{{ $search }}"
                            placeholder="Buscar corridas por nome..."
                            class="w-full pl-10 pr-4 py-2 border border-gray-300 dark:border-gray-600 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent dark:bg-gray-700 dark:text-white">
                        <svg class="absolute left-3 top-2.5 h-5 w-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                        </svg>
                    </div>
                </form>
                <button
                    onclick="abrirModalNovaCorrida()"
                    class="px-6 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg font-medium transition-colors">
                    + Nova Corrida
                </button>
            </div>

            <!-- Lista de corridas -->
            @if($corridas->count() > 0)
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                    <thead class="bg-gray-50 dark:bg-gray-700">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Nome</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Data</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Taxa (%)</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Ações</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white dark:bg-gray-800 divide-y divide-gray-200 dark:divide-gray-700">
                        @foreach($corridas as $corrida)
                        <tr class="hover:bg-gray-50 dark:hover:bg-gray-700">
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900 dark:text-white">
                                {{ $corrida->nome }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 dark:text-gray-400">
                                {{ $corrida->data->format('d/m/Y H:i') }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 dark:text-gray-400">
                                {{ number_format($corrida->taxa, 2, ',', '.') }}%
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm">
                                <a
                                    href="{{ route('home', ['corrida_id' => $corrida->id]) }}"
                                    class="text-blue-600 hover:text-blue-900 dark:text-blue-400 dark:hover:text-blue-300 font-medium">
                                    Entrar
                                </a>
                                <span class="mx-2">|</span>
                                <a
                                    href="#"
                                    class="btn-editar-corrida text-green-600 hover:text-green-900 dark:text-green-400 dark:hover:text-green-300 font-medium"
                                    data-corrida-id="{{ $corrida->id }}"
                                    data-corrida-nome="{{ $corrida->nome }}"
                                    data-corrida-data="{{ $corrida->data->format('Y-m-d\TH:i') }}"
                                    data-corrida-taxa="{{ $corrida->taxa }}"
                                    data-corrida-animais="{{ $corrida->animais->map->only(['id', 'chave', 'nome'])->toJson() }}">
                                    Editar
                                </a>
                                <span class="mx-2">|</span>
                                <form id="delete-form-{{ $corrida->id }}" action="{{ route('corridas.destroy', $corrida->id) }}" method="POST" style="display: none;">
                                    @csrf
                                    @method('DELETE')
                                </form>
                                <a
                                    class="text-red-600 hover:text-red-900 dark:text-red-400 dark:hover:text-red-300 font-medium cursor-pointer"
                                    onclick="event.preventDefault(); excluirCorrida({{ $corrida->id }})">
                                    Deletar
                                </a>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <!-- Paginação -->
            <div class="mt-6">
                {{ $corridas->links() }}
            </div>
            @else
            <div class="text-center py-12">
                <p class="text-gray-500 dark:text-gray-400">Nenhuma corrida encontrada.</p>
            </div>
            @endif
        </div>
        @else
        <!-- Detalhes da Corrida Selecionada -->
        @php
            $animaisJson = $corridaSelecionada->animais->map->only(['id', 'chave', 'nome'])->toJson();
            $nomesApostadores = $apostadores->pluck('nome'); // $apostadores é reutilizada no cálculo dos prêmios
            $chavesPorAnimal = $corridaSelecionada->animais->pluck('chave', 'nome');
            $botaoEditar = 'px-3 py-1.5 text-sm bg-green-600 hover:bg-green-700 text-white rounded-lg font-medium transition-colors';
            $botaoExcluir = 'px-3 py-1.5 text-sm bg-red-600 hover:bg-red-700 text-white rounded-lg font-medium transition-colors';
            $apostasJson = $corridaSelecionada->apostas->map(fn ($a) => [
                'id' => $a->id,
                'rodada' => $a->rodada,
                'apostador' => $a->apostador->nome,
                'animal' => $a->animal,
                'valor' => $a->valor,
                'lo' => $a->lo,
            ])->toJson();
            $campoLinha = 'w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-transparent bg-white dark:bg-gray-700 text-gray-900 dark:text-white';
        @endphp
        <div id="detalhes-corrida" class="space-y-6" data-animais="{{ $animaisJson }}" data-apostas="{{ $apostasJson }}">
            <!-- Header da corrida -->
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow-md p-6">
                <div class="flex flex-wrap justify-between items-center gap-4">
                    <div>
                        <h2 class="text-2xl font-bold text-gray-900 dark:text-white">{{ $corridaSelecionada->nome }}</h2>
                        <p class="text-gray-600 dark:text-gray-400 mt-1">
                            Data: {{ $corridaSelecionada->data->format('d/m/Y H:i') }} |
                            Taxa: {{ number_format($corridaSelecionada->taxa, 2, ',', '.') }}%
                        </p>
                    </div>
                    @php
                        $totalApostado = $corridaSelecionada->apostas->sum(function($aposta) {
                            return ($aposta->valor ?? 0) + ($aposta->lo ?? 0);
                        });
                    @endphp
                    <div class="px-4 py-2 bg-blue-50 dark:bg-blue-900/30 border border-blue-200 dark:border-blue-700 rounded-lg whitespace-nowrap">
                        <span class="text-sm text-gray-600 dark:text-gray-400">Total Apostado:</span>
                        <span class="ml-2 text-lg font-bold text-blue-600 dark:text-blue-400">
                            R$ {{ number_format($totalApostado, 2, ',', '.') }}
                        </span>
                    </div>
                </div>

                <!-- Ações -->
                <div class="flex flex-wrap items-center gap-2 mt-4 pt-4 border-t border-gray-200 dark:border-gray-700">
                    <button
                        type="button"
                        onclick="abrirModalNovaAposta()"
                        class="px-4 py-2 bg-green-600 hover:bg-green-700 text-white rounded-lg font-medium whitespace-nowrap transition-colors">
                        + Nova Aposta
                    </button>
                    <button
                        type="button"
                        class="btn-editar-corrida px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg font-medium whitespace-nowrap transition-colors"
                        data-corrida-id="{{ $corridaSelecionada->id }}"
                        data-corrida-nome="{{ $corridaSelecionada->nome }}"
                        data-corrida-data="{{ $corridaSelecionada->data->format('Y-m-d\TH:i') }}"
                        data-corrida-taxa="{{ $corridaSelecionada->taxa }}"
                        data-corrida-animais="{{ $animaisJson }}">
                        Editar Corrida / Animais
                    </button>

                    @if($corridaSelecionada->apostas->count() > 0)
                    <a
                        href="{{ route('relatorios.imprimir.todos', $corridaSelecionada->id) }}"
                        target="_blank"
                        class="px-4 py-2 bg-purple-600 hover:bg-purple-700 text-white rounded-lg font-medium whitespace-nowrap transition-colors flex items-center gap-2">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path>
                        </svg>
                        Imprimir Todos
                    </a>
                    @endif
                    <a
                        href="{{ route('home') }}"
                        class="ml-auto px-4 py-2 bg-gray-600 hover:bg-gray-700 text-white rounded-lg font-medium whitespace-nowrap transition-colors">
                        Voltar
                    </a>
                </div>
            </div>

            <!-- Total apostado em cada animal, somando todas as rodadas -->
            @if($corridaSelecionada->animais->isNotEmpty())
            @php
                $totalPorAnimal = $corridaSelecionada->apostas->groupBy('animal')
                    ->map(fn ($apostas) => $apostas->sum(fn ($a) => ($a->valor ?? 0) + ($a->lo ?? 0)));
            @endphp
            <div id="total-por-animal" class="bg-white dark:bg-gray-800 rounded-lg shadow-md p-6">
                <h3 class="text-xl font-bold text-gray-900 dark:text-white mb-4">Total Apostado por Animal</h3>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                        <thead class="bg-gray-50 dark:bg-gray-700">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Chave</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Animal</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Total Apostado</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                            @foreach($corridaSelecionada->animais as $animal)
                            <tr class="hover:bg-gray-50 dark:hover:bg-gray-700">
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 dark:text-gray-400">{{ $animal->chave }}</td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900 dark:text-white">{{ $animal->nome }}</td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-bold text-blue-600 dark:text-blue-400">R$ {{ number_format($totalPorAnimal[$animal->nome] ?? 0, 2, ',', '.') }}</td>
                            </tr>
                            @endforeach
                        </tbody>
                        <tfoot class="border-t-2 border-gray-200 dark:border-gray-700">
                            <tr>
                                <td colspan="2" class="px-6 py-4 text-sm font-bold text-gray-900 dark:text-white">Total Geral</td>
                                <td class="px-6 py-4 whitespace-nowrap text-lg font-bold text-blue-600 dark:text-blue-400">R$ {{ number_format($totalApostado, 2, ',', '.') }}</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
            @endif

            <!-- Seções Copiar para WhatsApp e Prêmios por Animal -->
            @if($corridaSelecionada->apostas->count() > 0)
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <!-- Seção Copiar para WhatsApp -->
                <div class="bg-white dark:bg-gray-800 rounded-lg shadow-md p-6">
                    <h3 class="text-xl font-bold text-gray-900 dark:text-white mb-4">Lista de valores a pagar</h3>
                @php
                    // Agrupar apostas por apostador e calcular total de cada um
                    $apostadoresComTotal = $corridaSelecionada->apostas->groupBy('apostador_id')->map(function($apostas) {
                        $apostador = $apostas->first()->apostador;
                        $total = $apostas->sum(function($aposta) {
                            return ($aposta->valor ?? 0) + ($aposta->lo ?? 0);
                        });
                        return [
                            'nome' => $apostador->nome,
                            'total' => $total
                        ];
                    })->sortBy('nome')->values();
                    
                    // Gerar texto formatado
                    $larguraTotal = 28;
                    $cabecalhoEsq = "Apostadores:";
                    $cabecalhoDir = "Á pagar:";
                    $espacosCabecalho = str_repeat(' ', max(1, $larguraTotal - mb_strlen($cabecalhoEsq) - mb_strlen($cabecalhoDir)));
                    $textoWhatsApp = $cabecalhoEsq . $espacosCabecalho . $cabecalhoDir . "\n\n";
                    foreach($apostadoresComTotal as $item) {
                        $nome = $item['nome'];
                        $total = number_format($item['total'], 2, ',', '.');
                        $textoValor = ">R$" . $total;
                        $tamanhoNome = mb_strlen($nome);
                        $tamanhoValor = mb_strlen($textoValor);
                        $tracosNecessarios = max(1, $larguraTotal - $tamanhoNome - $tamanhoValor);
                        $tracos = str_repeat('-', $tracosNecessarios);
                        $textoWhatsApp .= $nome . $tracos . $textoValor . "\n\n";
                    }
                @endphp
                <div class="space-y-4">
                    <!-- Accordion para texto -->
                    <div>
                        <button
                            onclick="toggleAccordion('accordion-whatsapp')"
                            class="w-full flex items-center justify-between px-4 py-3 bg-gray-100 dark:bg-gray-700 hover:bg-gray-200 dark:hover:bg-gray-600 rounded-lg transition-colors">
                            <span class="text-sm font-medium text-gray-700 dark:text-gray-300">Ver texto formatado</span>
                            <svg id="icon-accordion-whatsapp" class="w-5 h-5 text-gray-500 dark:text-gray-400 transform transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                            </svg>
                        </button>
                        <div id="accordion-whatsapp" class="hidden mt-2">
                            <div class="bg-gray-50 dark:bg-gray-900 border border-gray-200 dark:border-gray-700 rounded-lg p-4">
                                <pre id="texto-whatsapp" class="text-sm text-gray-800 dark:text-gray-200 whitespace-pre-wrap font-mono">{{ $textoWhatsApp }}</pre>
                            </div>
                        </div>
                    </div>
                    <!-- Botão de copiar sempre visível -->
                    <button
                        onclick="copiarParaWhatsApp(event)"
                        class="w-full px-6 py-3 bg-green-600 hover:bg-green-700 text-white rounded-lg font-medium transition-colors flex items-center justify-center gap-2">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"></path>
                        </svg>
                        Copiar para WhatsApp
                    </button>
                </div>
                </div>

                <!-- Seção Prêmios por Animal -->
                <div class="bg-white dark:bg-gray-800 rounded-lg shadow-md p-6">
                    <h3 class="text-xl font-bold text-gray-900 dark:text-white mb-4">Prêmios por Animal</h3>
                @php
                    $todasApostas = $corridaSelecionada->apostas;
                    $taxa = $corridaSelecionada->taxa / 100;
                    
                    // Agrupar apostas por animal
                    $apostasPorAnimal = $todasApostas->groupBy('animal')->sortKeys();
                    
                    $premiosPorAnimal = [];
                    
                    foreach($apostasPorAnimal as $animal => $apostasAnimal) {
                        // Agrupar apostas por rodada
                        $apostasPorRodada = $apostasAnimal->groupBy('rodada');
                        
                        $premiosApostadores = [];
                        
                        foreach($apostasPorRodada as $rodada => $apostasRodadaAnimal) {
                            // Buscar todas as apostas da rodada (todos os animais)
                            $todasApostasRodada = $todasApostas->where('rodada', $rodada);
                            
                            // Calcular total apostado na rodada
                            $totalRodada = $todasApostasRodada->sum(function($a) {
                                return ($a->valor ?? 0) + ($a->lo ?? 0);
                            });
                            
                            // Prêmio líquido da rodada (após taxa)
                            $premioLiquidoRodada = $totalRodada * (1 - $taxa);
                            
                            // Total apostado no animal nesta rodada
                            $totalApostadoAnimalRodada = $apostasRodadaAnimal->sum(function($a) {
                                return ($a->valor ?? 0) + ($a->lo ?? 0);
                            });
                            
                            if ($totalApostadoAnimalRodada > 0) {
                                // Para cada apostador que apostou no animal nesta rodada
                                $apostasPorApostador = $apostasRodadaAnimal->groupBy('apostador_id');
                                
                                foreach($apostasPorApostador as $apostadorId => $apostasApostador) {
                                    $primeiraAposta = $apostasApostador->first();
                                    if (!$primeiraAposta || !$primeiraAposta->apostador) {
                                        continue;
                                    }
                                    
                                    $apostador = $primeiraAposta->apostador;
                                    
                                    // Total apostado pelo apostador no animal nesta rodada
                                    $totalApostadoApostador = $apostasApostador->sum(function($a) {
                                        return ($a->valor ?? 0) + ($a->lo ?? 0);
                                    });
                                    
                                    // Proporção e prêmio
                                    $proporcao = $totalApostadoApostador / $totalApostadoAnimalRodada;
                                    $premio = $premioLiquidoRodada * $proporcao;
                                    
                                    // Acumular prêmio do apostador para este animal
                                    if (!isset($premiosApostadores[$apostadorId])) {
                                        $premiosApostadores[$apostadorId] = [
                                            'nome' => $apostador->nome ?? 'Desconhecido',
                                            'premio' => 0
                                        ];
                                    }
                                    $premiosApostadores[$apostadorId]['premio'] += $premio;
                                }
                            }
                        }
                        
                        // Ordenar por nome do apostador
                        usort($premiosApostadores, function($a, $b) {
                            return strcmp($a['nome'], $b['nome']);
                        });
                        
                        $premiosPorAnimal[$animal] = $premiosApostadores;
                    }
                    
                    // Gerar texto formatado para copiar
                    $larguraTotal = 28;
                    $textoPremios = "Prêmios por animal\n\n\n";
                    foreach($premiosPorAnimal as $animal => $apostadores) {
                        $textoPremios .= "*Animal " . $animal . "*\n";
                        
                        // Calcular alinhamento do cabeçalho "Prêmio" para ficar alinhado com os valores R$
                        $textoCabecalhoApostador = "Apostador";
                        $textoCabecalhoPremio = "Prêmio";
                        $tamanhoCabecalhoApostador = mb_strlen($textoCabecalhoApostador);
                        $tamanhoCabecalhoPremio = mb_strlen($textoCabecalhoPremio);
                        
                        // Os valores R$ terminam na posição $larguraTotal
                        // Alinhar "Prêmio" para terminar na mesma posição (alinhamento à direita)
                        $posicaoFinalPremio = $larguraTotal;
                        $posicaoInicioPremio = $posicaoFinalPremio - $tamanhoCabecalhoPremio;
                        $espacosCabecalho = str_repeat(' ', max(1, $posicaoInicioPremio - $tamanhoCabecalhoApostador));
                        $textoPremios .= $textoCabecalhoApostador . $espacosCabecalho . $textoCabecalhoPremio . "\n";
                        
                        $totalAnimal = 0;
                        foreach($apostadores as $dados) {
                            $nome = $dados['nome'];
                            $totalAnimal += $dados['premio'];
                            $premio = number_format($dados['premio'], 2, ',', '.');
                            $textoValor = "R$" . $premio;
                            $tamanhoNome = mb_strlen($nome);
                            $tamanhoValor = mb_strlen($textoValor);
                            // Calcular traços para alinhar o valor na mesma posição
                            $tracosNecessarios = max(1, $larguraTotal - $tamanhoNome - $tamanhoValor - 1); // -1 para o ">"
                            $tracos = str_repeat('-', $tracosNecessarios);
                            $textoPremios .= $nome . $tracos . ">" . $textoValor . "\n";
                        }

                        $textoTotalLabel = "TOTAL";
                        $textoTotalValor = "R$" . number_format($totalAnimal, 2, ',', '.');
                        $tracosTotal = str_repeat('-', max(1, $larguraTotal - mb_strlen($textoTotalLabel) - mb_strlen($textoTotalValor) - 1));
                        $textoPremios .= "\n*" . $textoTotalLabel . "*" . $tracosTotal . ">*" . $textoTotalValor . "*\n";
                        $textoPremios .= "\n\n";
                    }
                @endphp
                <div class="space-y-4">
                    <!-- Accordion para texto -->
                    <div>
                        <button
                            onclick="toggleAccordion('accordion-premios')"
                            class="w-full flex items-center justify-between px-4 py-3 bg-gray-100 dark:bg-gray-700 hover:bg-gray-200 dark:hover:bg-gray-600 rounded-lg transition-colors">
                            <span class="text-sm font-medium text-gray-700 dark:text-gray-300">Ver texto formatado</span>
                            <svg id="icon-accordion-premios" class="w-5 h-5 text-gray-500 dark:text-gray-400 transform transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                            </svg>
                        </button>
                        <div id="accordion-premios" class="hidden mt-2">
                            <div class="bg-gray-50 dark:bg-gray-900 border border-gray-200 dark:border-gray-700 rounded-lg p-4">
                                <pre id="texto-premios" class="text-sm text-gray-800 dark:text-gray-200 whitespace-pre-wrap font-mono">{{ $textoPremios }}</pre>
                            </div>
                        </div>
                    </div>
                    <!-- Botão de copiar sempre visível -->
                    <button
                        onclick="copiarPremios(event)"
                        class="w-full px-6 py-3 bg-green-600 hover:bg-green-700 text-white rounded-lg font-medium transition-colors flex items-center justify-center gap-2">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"></path>
                        </svg>
                        Copiar Prêmios para WhatsApp
                    </button>
                </div>
                </div>
            </div>
            @endif

            <!-- Seção de Relatórios -->
            @if($corridaSelecionada->apostas->count() > 0)
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow-md p-6">
                <h3 class="text-xl font-bold text-gray-900 dark:text-white mb-4">Relatórios e Impressões</h3>
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3">
                    @php
                    $apostadoresUnicos = $corridaSelecionada->apostas->map(function($aposta) {
                    return $aposta->apostador;
                    })->unique('id')->values();
                    @endphp
                    @foreach($apostadoresUnicos as $apostador)
                    <a
                        href="{{ route('relatorios.imprimir.apostador', ['corridaId' => $corridaSelecionada->id, 'apostadorId' => $apostador->id]) }}"
                        target="_blank"
                        class="flex items-center justify-between px-4 py-3 bg-gradient-to-r from-blue-50 to-blue-100 dark:from-blue-900 dark:to-blue-800 border border-blue-200 dark:border-blue-700 rounded-lg hover:shadow-md transition-all">
                        <div class="flex items-center gap-3">
                            <svg class="w-5 h-5 text-blue-600 dark:text-blue-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path>
                            </svg>
                            <span class="text-sm font-medium text-gray-900 dark:text-white">{{ $apostador->nome }}</span>
                        </div>
                        <svg class="w-4 h-4 text-blue-600 dark:text-blue-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path>
                        </svg>
                    </a>
                    @endforeach
                </div>
            </div>
            @endif

            <!-- Lista de Apostas -->
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow-md p-6">
                <datalist id="lista-apostadores">
                    @foreach($nomesApostadores as $nomeApostador)
                    <option value="{{ $nomeApostador }}"></option>
                    @endforeach
                </datalist>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                        <thead class="bg-gray-50 dark:bg-gray-700">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Chave</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Animal</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Apostador</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Rodada</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Valor</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">LO</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Ações</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white dark:bg-gray-800 divide-y divide-gray-200 dark:divide-gray-700">
                            @foreach($corridaSelecionada->apostas as $aposta)
                            <tr class="hover:bg-gray-50 dark:hover:bg-gray-700">
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 dark:text-gray-400">
                                    {{ $chavesPorAnimal[$aposta->animal] ?? '' }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 dark:text-gray-400">
                                    {{ $aposta->animal }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900 dark:text-white">
                                    {{ $aposta->apostador->nome }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 dark:text-gray-400">
                                    {{ $aposta->rodada }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 dark:text-gray-400">
                                    R$ {{ number_format($aposta->valor, 2, ',', '.') }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 dark:text-gray-400">
                                    R$ {{ number_format($aposta->lo, 2, ',', '.') }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm">
                                    <button
                                        type="button"
                                        class="btn-editar-aposta {{ $botaoEditar }}"
                                        data-aposta-id="{{ $aposta->id }}"
                                        data-aposta-apostador-nome="{{ $aposta->apostador->nome ?? '' }}"
                                        data-aposta-rodada="{{ $aposta->rodada }}"
                                        data-aposta-animal="{{ $aposta->animal }}"
                                        data-aposta-valor="{{ $aposta->valor }}"
                                        data-aposta-lo="{{ $aposta->lo }}">
                                        Editar
                                    </button>
                                    <button type="button" class="btn-excluir-aposta {{ $botaoExcluir }} ml-1" data-aposta-id="{{ $aposta->id }}">
                                        Excluir
                                    </button>
                                </td>
                            </tr>
                            @endforeach

                            @if($corridaSelecionada->apostas->isEmpty())
                            <tr>
                                <td colspan="7" class="px-6 py-6 text-center text-sm text-gray-500 dark:text-gray-400">
                                    Nenhuma aposta cadastrada ainda.
                                </td>
                            </tr>
                            @endif
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        @endif
    </div>

    <!-- Modal Nova/Editar Corrida -->
    <div id="modal-nova-corrida" class="hidden fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
        <div class="relative top-20 mx-auto p-5 border w-full max-w-lg shadow-lg rounded-md bg-white dark:bg-gray-800">
            <div class="mt-3">
                <div class="flex justify-between items-center mb-4">
                    <h3 id="modal-corrida-titulo" class="text-lg font-bold text-gray-900 dark:text-white">Nova Corrida</h3>
                    <button
                        onclick="fecharModalCorrida()"
                        class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-200">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                        </svg>
                    </button>
                </div>
                <form id="form-corrida" method="POST" action="{{ route('corridas.store') }}">
                    @csrf
                    <input type="hidden" id="method-field" name="_method" value="">
                    <input type="hidden" id="corrida-id" name="_corrida_id" value="">
                    <div class="space-y-4">
                        <div id="erro-corrida" class="hidden bg-red-100 border border-red-400 text-red-700 text-sm px-4 py-3 rounded" role="alert">
                            @foreach(array_unique($errors->all()) as $error)
                            <p>{{ $error }}</p>
                            @endforeach
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Nome *</label>
                            <input
                                type="text"
                                id="corrida-nome"
                                name="nome"
                                required
                                class="w-full px-4 py-2 border border-gray-300 dark:border-gray-600 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent dark:bg-gray-700 dark:text-white">
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Data e Hora *</label>
                            <input
                                type="datetime-local"
                                id="corrida-data"
                                name="data"
                                required
                                class="w-full px-4 py-2 border border-gray-300 dark:border-gray-600 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent dark:bg-gray-700 dark:text-white">
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Taxa (%) *</label>
                            <input
                                type="number"
                                id="corrida-taxa"
                                name="taxa"
                                step="0.01"
                                required
                                min="0"
                                max="100"
                                class="w-full px-4 py-2 border border-gray-300 dark:border-gray-600 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent dark:bg-gray-700 dark:text-white">
                        </div>

                        <div>
                            <div class="flex gap-2 mb-1 text-sm font-medium text-gray-700 dark:text-gray-300">
                                <span class="w-24">Chave</span>
                                <span class="flex-1">Animal</span>
                            </div>
                            <div id="lista-animais" class="space-y-2"></div>
                        </div>

                        <div class="flex gap-3">
                            <button
                                type="submit"
                                id="btn-salvar-corrida"
                                class="flex-1 px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg font-medium transition-colors">
                                Cadastrar
                            </button>
                            <button
                                type="button"
                                onclick="fecharModalCorrida()"
                                class="flex-1 px-4 py-2 bg-gray-600 hover:bg-gray-700 text-white rounded-lg font-medium transition-colors">
                                Cancelar
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <template id="template-animal">
        <div class="linha-animal flex items-center gap-2">
            <input type="hidden" data-campo="id">
            <input type="number" data-campo="chave" min="1" step="1" placeholder="Chave" aria-label="Chave"
                class="w-24 px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent dark:bg-gray-700 dark:text-white">
            <input type="text" data-campo="nome" maxlength="255" placeholder="Animal" aria-label="Animal" autocomplete="off"
                class="flex-1 min-w-0 px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent dark:bg-gray-700 dark:text-white">
            <button type="button" title="Remover animal" aria-label="Remover animal"
                class="btn-remover-animal w-8 h-10 text-xl leading-none text-gray-400 hover:text-red-600">&times;</button>
            <button type="button" title="Adicionar outro animal" aria-label="Adicionar outro animal"
                class="btn-adicionar-animal w-10 h-10 bg-blue-600 hover:bg-blue-700 text-white text-xl leading-none rounded-lg font-medium transition-colors">+</button>
        </div>
    </template>

    @if($corridaSelecionada)
    <!-- Modal Nova Aposta: a rodada inteira, um card por animal com quantas apostas precisar -->
    <div id="modal-nova-aposta" class="hidden fixed inset-0 bg-gray-600 bg-opacity-50 h-full w-full z-50">
        <div class="mx-auto my-[4vh] max-h-[92vh] w-full max-w-6xl flex flex-col border shadow-lg rounded-md bg-white dark:bg-gray-800">
            <form id="form-nova-aposta" method="POST" action="{{ route('apostas.store') }}" class="flex flex-col min-h-0">
                <div class="flex justify-between items-center gap-4 px-5 py-4 border-b border-gray-200 dark:border-gray-700">
                    <div class="flex flex-wrap items-center gap-x-6 gap-y-2">
                        <h3 class="text-lg font-bold text-gray-900 dark:text-white">Apostas da Rodada</h3>
                        <div class="flex items-center gap-2">
                            <label for="numero-rodada" class="text-sm font-medium text-gray-700 dark:text-gray-300">Rodada *</label>
                            <div class="w-24">
                                <input type="number" id="numero-rodada" required min="1" step="1" class="{{ $campoLinha }}">
                            </div>
                        </div>
                    </div>
                    <button type="button" onclick="fecharModalNovaAposta()" aria-label="Fechar"
                        class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-200">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                        </svg>
                    </button>
                </div>

                <p id="aviso-rodada" class="hidden px-5 py-2 text-sm bg-amber-50 dark:bg-amber-900/30 text-amber-800 dark:text-amber-200 border-b border-amber-200 dark:border-amber-700" role="status"></p>

                <div class="flex-1 min-h-0 overflow-y-auto px-5 py-4">
                    <p class="mb-3 text-sm text-gray-500 dark:text-gray-400">
                        <strong>Enter</strong> avança os campos e, no LO, abre outra aposta no mesmo animal. Com o apostador em branco, <strong>Enter</strong> passa para o próximo animal.
                    </p>
                    <div id="cards-rodada" class="grid grid-cols-1 lg:grid-cols-2 gap-4 items-start"></div>
                </div>

                <div class="px-5 py-4 border-t border-gray-200 dark:border-gray-700">
                    <p id="erro-nova-aposta" class="hidden mb-3 text-sm text-red-600 dark:text-red-400" role="alert"></p>
                    <div class="flex flex-wrap items-center justify-between gap-4">
                        <div class="flex flex-wrap items-center gap-x-6 gap-y-1 text-sm text-gray-600 dark:text-gray-400">
                            <span>Apostas: <strong id="quantidade-rodada" class="text-gray-900 dark:text-white"></strong></span>
                            <span>Valor: <strong id="total-valor-rodada" class="text-gray-900 dark:text-white"></strong></span>
                            <span>LO: <strong id="total-lo-rodada" class="text-gray-900 dark:text-white"></strong></span>
                            <span><span id="rotulo-total-rodada"></span> <strong id="total-rodada" class="ml-1 text-lg text-blue-600 dark:text-blue-400"></strong></span>
                        </div>
                        <button type="submit"
                            class="px-6 py-2 bg-green-600 hover:bg-green-700 disabled:opacity-50 text-white rounded-lg font-medium transition-colors">
                            Salvar rodada
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <template id="template-card-animal">
        <section class="card-animal border border-gray-200 dark:border-gray-700 rounded-lg overflow-hidden">
            <header class="flex items-center gap-3 px-3 py-2 bg-gray-50 dark:bg-gray-700">
                <span data-info="chave" title="Chave" class="shrink-0 min-w-8 px-2 py-1 text-center text-sm font-bold rounded bg-blue-600 text-white"></span>
                <h4 data-info="nome" class="flex-1 min-w-0 truncate font-semibold text-gray-900 dark:text-white"></h4>
                <span data-info="quantidade" class="shrink-0 text-xs text-gray-500 dark:text-gray-300"></span>
                <strong data-info="total" class="shrink-0 text-sm text-blue-600 dark:text-blue-400"></strong>
            </header>
            <div class="p-3">
                <div class="flex gap-2 mb-1 text-xs font-medium text-gray-500 dark:text-gray-300">
                    <span class="flex-1">Apostador</span>
                    <span class="w-24">Valor (R$)</span>
                    <span class="w-24">LO (R$)</span>
                    <span class="w-7"></span>
                </div>
                <div data-info="linhas" class="space-y-2"></div>
                <button type="button" class="btn-adicionar-aposta mt-2 w-full px-3 py-1.5 text-sm font-medium rounded-lg border border-dashed border-green-600 text-green-700 dark:text-green-400 hover:bg-green-50 dark:hover:bg-green-900/20 transition-colors">
                    + Adicionar aposta
                </button>
            </div>
        </section>
    </template>

    <template id="template-linha-aposta">
        <div class="linha-aposta flex items-center gap-2">
            <div class="flex-1 min-w-0">
                <input type="text" data-campo="apostador_nome" list="lista-apostadores" maxlength="255" autocomplete="off" placeholder="Nome do apostador" aria-label="Apostador" class="{{ $campoLinha }}">
            </div>
            <div class="w-24">
                <input type="number" data-campo="valor" step="0.01" min="0" placeholder="0,00" aria-label="Valor" class="{{ $campoLinha }}">
            </div>
            <div class="w-24">
                <input type="number" data-campo="lo" step="0.01" min="0" placeholder="0,00" aria-label="LO" class="{{ $campoLinha }}">
            </div>
            <button type="button" tabindex="-1" class="btn-remover-aposta w-7 h-7 shrink-0 text-xl leading-none rounded text-gray-400 hover:text-red-600" title="Remover aposta" aria-label="Remover aposta">&times;</button>
        </div>
    </template>
    @endif

    <!-- Modal Editar Aposta -->
    <div id="modal-aposta" class="hidden fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
        <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white dark:bg-gray-800">
            <div class="mt-3">
                <div class="flex justify-between items-center mb-4">
                    <h3 id="modal-aposta-titulo" class="text-lg font-bold text-gray-900 dark:text-white">Editar Aposta</h3>
                    <button
                        onclick="fecharModalAposta()"
                        class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-200">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                        </svg>
                    </button>
                </div>
                <form id="form-aposta" method="POST" action="">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="corrida_id" value="{{ $corridaSelecionada?->id }}">

                    <div class="space-y-4">
                        <div>
                            <label for="aposta-chave" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Chave</label>
                            <input type="text" id="aposta-chave" readonly tabindex="-1" title="A chave só é alterada no cadastro da corrida"
                                class="w-full px-4 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-gray-100 dark:bg-gray-900 text-gray-500 dark:text-gray-400 cursor-not-allowed focus:outline-none">
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Animal *</label>
                            <select id="aposta-animal" name="animal" data-campo-chave="aposta-chave" required
                                class="w-full px-4 py-2 border border-gray-300 dark:border-gray-600 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent bg-white dark:bg-gray-700 dark:text-white"></select>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Apostador *</label>
                            <input type="text" id="aposta-apostador" name="apostador_nome" list="lista-apostadores" required maxlength="255" autocomplete="off"
                                class="w-full px-4 py-2 border border-gray-300 dark:border-gray-600 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent bg-white dark:bg-gray-700 dark:text-white">
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Rodada *</label>
                            <input type="number" id="aposta-rodada" name="rodada" required min="1" step="1"
                                class="w-full px-4 py-2 border border-gray-300 dark:border-gray-600 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent bg-white dark:bg-gray-700 dark:text-white">
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Valor (R$)</label>
                            <input
                                type="number"
                                id="aposta-valor"
                                name="valor"
                                step="0.01"
                                min="0"
                                class="w-full px-4 py-2 border border-gray-300 dark:border-gray-600 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent dark:bg-gray-700 dark:text-white">
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">LO (R$)</label>
                            <input
                                type="number"
                                id="aposta-lo"
                                name="lo"
                                step="0.01"
                                min="0"
                                class="w-full px-4 py-2 border border-gray-300 dark:border-gray-600 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent dark:bg-gray-700 dark:text-white">
                        </div>

                        <p id="erro-edicao-aposta" class="hidden text-sm text-red-600 dark:text-red-400" role="alert"></p>

                        <div class="flex gap-3">
                            <button
                                type="submit"
                                class="flex-1 px-4 py-2 bg-green-600 hover:bg-green-700 text-white rounded-lg font-medium transition-colors">
                                Salvar
                            </button>
                            <button
                                type="button"
                                onclick="fecharModalAposta()"
                                class="flex-1 px-4 py-2 bg-gray-600 hover:bg-gray-700 text-white rounded-lg font-medium transition-colors">
                                Cancelar
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <template id="template-dialogo">
        <dialog class="m-auto p-5 w-full max-w-md border shadow-lg rounded-md bg-white dark:bg-gray-800 text-gray-900 dark:text-white backdrop:bg-gray-600/50" aria-labelledby="dialogo-mensagem">
            <form method="dialog">
                <p id="dialogo-mensagem" class="mb-5"></p>
                <div class="flex justify-end gap-3">
                    <button value="" data-dialogo="cancelar"
                        class="px-4 py-2 bg-gray-600 hover:bg-gray-700 text-white rounded-lg font-medium transition-colors">
                        Cancelar
                    </button>
                    <button value="ok" data-dialogo="ok" autofocus
                        class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg font-medium transition-colors">
                        OK
                    </button>
                </div>
            </form>
        </dialog>
    </template>

    <script>
        // --- Avisos e confirmações ---
        // Não use alert()/confirm(): no Windows, o Electron não devolve o foco do teclado
        // à página depois deles e os campos param de aceitar digitação.
        function abrirDialogo(mensagem, textoOk, podeCancelar) {
            const dialogo = document.getElementById('template-dialogo').content.firstElementChild.cloneNode(true);
            dialogo.querySelector('#dialogo-mensagem').textContent = mensagem;
            dialogo.querySelector('[data-dialogo="ok"]').textContent = textoOk;
            if (!podeCancelar) dialogo.querySelector('[data-dialogo="cancelar"]').remove();
            document.body.appendChild(dialogo);

            return new Promise(function(resolve) {
                dialogo.addEventListener('close', function() {
                    dialogo.remove();
                    resolve(dialogo.returnValue === 'ok');
                });
                dialogo.showModal();
            });
        }

        function avisar(mensagem) {
            return abrirDialogo(mensagem, 'OK', false);
        }

        function confirmar(mensagem, textoOk) {
            return abrirDialogo(mensagem, textoOk, true);
        }

        async function excluirCorrida(id) {
            if (await confirmar('Tem certeza que deseja deletar esta corrida?', 'Deletar')) {
                document.getElementById('delete-form-' + id).submit();
            }
        }

        // --- Modal de corrida e seus animais ---
        const listaAnimais = document.getElementById('lista-animais');
        const templateAnimal = document.getElementById('template-animal');
        let proximoIndiceAnimal = 0;

        function adicionarLinhaAnimal(animal = {}) {
            const linha = templateAnimal.content.firstElementChild.cloneNode(true);
            const indice = proximoIndiceAnimal++;
            linha.querySelectorAll('[data-campo]').forEach(function(input) {
                input.name = `animais[${indice}][${input.dataset.campo}]`;
                input.value = animal[input.dataset.campo] ?? '';
            });
            listaAnimais.appendChild(linha);
            atualizarBotoesAnimais();
            return linha;
        }

        // Só a última linha exibe o botão "+"
        function atualizarBotoesAnimais() {
            listaAnimais.querySelectorAll('.linha-animal').forEach(function(linha) {
                linha.querySelector('.btn-adicionar-animal').classList.toggle('invisible', linha !== listaAnimais.lastElementChild);
            });
        }

        function proximaLinhaAnimal() {
            adicionarLinhaAnimal().querySelector('[data-campo="chave"]').focus();
        }

        listaAnimais.addEventListener('click', function(e) {
            if (e.target.closest('.btn-adicionar-animal')) {
                proximaLinhaAnimal();
            } else if (e.target.closest('.btn-remover-animal')) {
                e.target.closest('.linha-animal').remove();
                if (!listaAnimais.children.length) adicionarLinhaAnimal();
                atualizarBotoesAnimais();
            }
        });

        listaAnimais.addEventListener('keydown', function(e) {
            if (e.key !== 'Enter' || !e.target.matches('[data-campo]')) return;
            e.preventDefault();
            if (e.target.dataset.campo === 'chave') {
                e.target.closest('.linha-animal').querySelector('[data-campo="nome"]').focus();
            } else if (e.target.value.trim()) {
                proximaLinhaAnimal();
            }
        });

        document.getElementById('form-corrida').addEventListener('submit', async function(e) {
            const linhas = [...listaAnimais.querySelectorAll('.linha-animal')].map(linha => ({
                id: linha.querySelector('[data-campo="id"]'),
                chave: linha.querySelector('[data-campo="chave"]'),
                nome: linha.querySelector('[data-campo="nome"]'),
            }));

            const chavesUsadas = new Set();
            for (const { id, chave, nome } of linhas) {
                if (chave.value && chavesUsadas.has(Number(chave.value))) {
                    e.preventDefault();
                    await avisar(`A chave ${Number(chave.value)} está repetida. Cada animal precisa de uma chave diferente.`);
                    chave.focus();
                    return;
                }
                if (chave.value) chavesUsadas.add(Number(chave.value));

                const semNome = !nome.value.trim();
                if (!semNome && !chave.value) {
                    e.preventDefault();
                    await avisar(`Informe a chave do animal "${nome.value.trim()}".`);
                    chave.focus();
                    return;
                }
                if (semNome && (id.value || chave.value)) {
                    e.preventDefault();
                    await avisar('Informe o nome do animal ou remova a linha.');
                    nome.focus();
                    return;
                }
            }
        });

        function abrirModalCorrida({ id = '', nome = '', data = '', taxa = '', animais = [] } = {}) {
            document.getElementById('corrida-id').value = id;
            document.getElementById('corrida-nome').value = nome;
            document.getElementById('corrida-data').value = data;
            document.getElementById('corrida-taxa').value = taxa;

            listaAnimais.innerHTML = '';
            animais.forEach(animal => adicionarLinhaAnimal(animal));
            if (!animais.length) adicionarLinhaAnimal();

            document.getElementById('modal-corrida-titulo').textContent = id ? 'Editar Corrida' : 'Nova Corrida';
            document.getElementById('btn-salvar-corrida').textContent = id ? 'Salvar' : 'Cadastrar';
            document.getElementById('form-corrida').action = id ? '/corridas/' + id : '{{ route("corridas.store") }}';
            document.getElementById('method-field').value = id ? 'PUT' : '';

            document.getElementById('modal-nova-corrida').classList.remove('hidden');
        }

        function abrirModalNovaCorrida() {
            abrirModalCorrida();
        }

        function fecharModalCorrida() {
            document.getElementById('modal-nova-corrida').classList.add('hidden');
        }

        // Delegado no document porque os detalhes da corrida são redesenhados a cada aposta
        document.addEventListener('click', function(e) {
            const btnCorrida = e.target.closest('.btn-editar-corrida');
            if (btnCorrida) {
                e.preventDefault();
                const d = btnCorrida.dataset;
                abrirModalCorrida({
                    id: d.corridaId,
                    nome: d.corridaNome,
                    data: d.corridaData,
                    taxa: d.corridaTaxa,
                    animais: JSON.parse(d.corridaAnimais),
                });
                return;
            }

            const btnAposta = e.target.closest('.btn-editar-aposta');
            if (btnAposta) {
                e.preventDefault();
                abrirModalEdicaoAposta(btnAposta.dataset);
                return;
            }

            const btnExcluir = e.target.closest('.btn-excluir-aposta');
            if (btnExcluir) excluirAposta(btnExcluir);
        });

        // Se o servidor recusou o formulário da corrida, reabre com o que foi digitado
        @if($errors->any() && array_key_exists('_corrida_id', old() ?? []))
        @php
            $corridaDigitada = [
                'id' => old('_corrida_id') ?? '',
                'nome' => old('nome') ?? '',
                'data' => old('data') ?? '',
                'taxa' => old('taxa') ?? '',
                'animais' => array_values(old('animais') ?? []),
            ];
        @endphp
        abrirModalCorrida({{ Js::from($corridaDigitada) }});
        document.getElementById('erro-corrida').classList.remove('hidden');
        @endif

        // --- Apostas ---
        function animaisDaCorrida() {
            return JSON.parse(document.getElementById('detalhes-corrida')?.dataset.animais || '[]');
        }

        function preencherAnimais(select, selecionado = '') {
            select.replaceChildren(
                new Option('Selecione', ''),
                ...animaisDaCorrida().map(a => new Option(a.nome, a.nome))
            );
            select.value = selecionado;
            mostrarChaveDoAnimal(select);
        }

        // A chave vem do cadastro do animal: aparece sozinha ao escolhê-lo
        function mostrarChaveDoAnimal(select) {
            const animal = animaisDaCorrida().find(a => a.nome === select.value);
            document.getElementById(select.dataset.campoChave).value = animal?.chave ?? '';
        }

        document.addEventListener('change', function(e) {
            if (e.target.matches('select[data-campo-chave]')) mostrarChaveDoAnimal(e.target);
        });

        function abrirModalEdicaoAposta(dados) {
            document.getElementById('aposta-apostador').value = dados.apostaApostadorNome;
            document.getElementById('aposta-rodada').value = dados.apostaRodada;
            preencherAnimais(document.getElementById('aposta-animal'), dados.apostaAnimal);
            document.getElementById('aposta-valor').value = dados.apostaValor;
            document.getElementById('aposta-lo').value = dados.apostaLo;
            document.getElementById('form-aposta').action = '/apostas/' + dados.apostaId;
            document.getElementById('erro-edicao-aposta').classList.add('hidden');
            document.getElementById('modal-aposta').classList.remove('hidden');
        }

        function fecharModalAposta() {
            document.getElementById('modal-aposta').classList.add('hidden');
        }

        // --- Janela da rodada: um card por animal, cada um com quantas apostas precisar ---
        const formNovaAposta = document.getElementById('form-nova-aposta');
        const cardsRodada = document.getElementById('cards-rodada');
        const numeroRodada = document.getElementById('numero-rodada');
        const erroNovaAposta = document.getElementById('erro-nova-aposta');
        const dinheiro = v => v.toLocaleString('pt-BR', { style: 'currency', currency: 'BRL' });

        function campoDaLinha(linha, campo) {
            return linha.querySelector(`[data-campo="${campo}"]`);
        }

        function infoDoCard(card, info) {
            return card.querySelector(`[data-info="${info}"]`);
        }

        function mostrarErroRodada(mensagem) {
            erroNovaAposta.textContent = mensagem;
            erroNovaAposta.classList.toggle('hidden', !mensagem);
        }

        // Apostas digitadas em um card (ou na rodada toda), sem as linhas em branco
        function apostasDigitadas(area) {
            return [...area.querySelectorAll('.linha-aposta')].map(linha => ({
                linha,
                animal: linha.closest('.card-animal').dataset.animal,
                apostador_nome: campoDaLinha(linha, 'apostador_nome').value.trim(),
                valor: campoDaLinha(linha, 'valor').value,
                lo: campoDaLinha(linha, 'lo').value,
            })).filter(a => a.apostador_nome || a.valor || a.lo);
        }

        function adicionarLinhaAposta(card) {
            const linha = document.getElementById('template-linha-aposta').content.firstElementChild.cloneNode(true);
            infoDoCard(card, 'linhas').appendChild(linha);
            return linha;
        }

        // Reaproveita a última linha se ela ainda estiver sem apostador
        function novaApostaNoCard(card) {
            const ultima = infoDoCard(card, 'linhas').lastElementChild;
            const linha = ultima && !campoDaLinha(ultima, 'apostador_nome').value.trim() ? ultima : adicionarLinhaAposta(card);
            campoDaLinha(linha, 'apostador_nome').focus();
        }

        function criarCardsRodada() {
            const template = document.getElementById('template-card-animal');
            cardsRodada.replaceChildren(...animaisDaCorrida().map(function(animal) {
                const card = template.content.firstElementChild.cloneNode(true);
                card.dataset.animal = animal.nome;
                infoDoCard(card, 'chave').textContent = animal.chave;
                infoDoCard(card, 'nome').textContent = animal.nome;
                infoDoCard(card, 'nome').title = animal.nome;
                adicionarLinhaAposta(card);
                return card;
            }));
        }

        function somarRodada() {
            const somar = (apostas, campo) => apostas.reduce((total, a) => total + Number(a[campo]), 0);

            [...cardsRodada.children].forEach(function(card) {
                const apostas = apostasDigitadas(card);
                infoDoCard(card, 'quantidade').textContent = `${apostas.length} ${apostas.length === 1 ? 'aposta' : 'apostas'}`;
                infoDoCard(card, 'total').textContent = dinheiro(somar(apostas, 'valor') + somar(apostas, 'lo'));
            });

            const todas = apostasDigitadas(cardsRodada);
            const valor = somar(todas, 'valor');
            const lo = somar(todas, 'lo');
            document.getElementById('quantidade-rodada').textContent = todas.length;
            document.getElementById('total-valor-rodada').textContent = dinheiro(valor);
            document.getElementById('total-lo-rodada').textContent = dinheiro(lo);
            document.getElementById('total-rodada').textContent = dinheiro(valor + lo);
        }

        // Rodada que já tem apostas aceita outras: avisa para evitar engano no número
        function avisarRodadaExistente() {
            const numero = Number(numeroRodada.value);
            const salvas = JSON.parse(document.getElementById('detalhes-corrida').dataset.apostas)
                .filter(a => numero && Number(a.rodada) === numero);
            const total = salvas.reduce((soma, a) => soma + Number(a.valor) + Number(a.lo), 0);
            const aviso = document.getElementById('aviso-rodada');
            aviso.textContent = salvas.length
                ? `A rodada ${numero} já tem ${salvas.length} ${salvas.length === 1 ? 'aposta salva' : 'apostas salvas'} (${dinheiro(total)}). As apostas digitadas aqui serão acrescentadas a ela.`
                : '';
            aviso.classList.toggle('hidden', !salvas.length);
            document.getElementById('rotulo-total-rodada').textContent = salvas.length ? 'Total das novas apostas:' : 'Total da rodada:';
        }

        // O nome digitado numa linha já aparece como sugestão nas próximas
        function sugerirApostador(nome) {
            const lista = document.getElementById('lista-apostadores');
            nome = nome.trim();
            if (nome && ![...lista.options].some(o => o.value.toLowerCase() === nome.toLowerCase())) {
                lista.appendChild(new Option('', nome));
            }
        }

        function abrirModalNovaAposta() {
            if (!animaisDaCorrida().length) {
                avisar('Cadastre os animais em "Editar Corrida / Animais" antes de adicionar apostas.');
                return;
            }
            numeroRodada.value = '';
            avisarRodadaExistente();
            criarCardsRodada();
            somarRodada();
            mostrarErroRodada('');
            document.getElementById('modal-nova-aposta').classList.remove('hidden');
            numeroRodada.focus();
        }

        async function fecharModalNovaAposta() {
            if (apostasDigitadas(cardsRodada).length && !await confirmar('Há apostas que ainda não foram salvas. Fechar mesmo assim?', 'Fechar')) return;
            document.getElementById('modal-nova-aposta').classList.add('hidden');
        }

        let salvandoAposta = false;

        async function salvarRodada() {
            if (salvandoAposta) return;
            const apostas = apostasDigitadas(cardsRodada);
            if (!apostas.length) {
                mostrarErroRodada('Informe pelo menos uma aposta.');
                return;
            }
            const semApostador = apostas.find(a => !a.apostador_nome);
            if (semApostador) {
                mostrarErroRodada(`Informe o apostador da aposta no animal "${semApostador.animal}".`);
                campoDaLinha(semApostador.linha, 'apostador_nome').focus();
                return;
            }

            const botao = formNovaAposta.querySelector('[type="submit"]');
            salvandoAposta = true;
            botao.disabled = true;
            mostrarErroRodada('');
            try {
                // JSON porque o PHP descarta, sem avisar, campos de formulário acima de max_input_vars
                await enviarAposta(formNovaAposta.action, JSON.stringify({
                    corrida_id: {{ Js::from($corridaSelecionada?->id) }},
                    rodada: numeroRodada.value,
                    apostas: apostas.map(({ linha, ...aposta }) => aposta),
                }));
                document.getElementById('modal-nova-aposta').classList.add('hidden');
                await atualizarTelasDeAposta();
            } catch (err) {
                mostrarErroRodada(err.message);
            } finally {
                botao.disabled = false;
                salvandoAposta = false;
            }
        }

        if (formNovaAposta) {
            formNovaAposta.addEventListener('submit', function(e) {
                e.preventDefault();
                salvarRodada();
            });

            numeroRodada.addEventListener('input', function() {
                mostrarErroRodada('');
                avisarRodadaExistente();
            });

            cardsRodada.addEventListener('input', somarRodada);

            cardsRodada.addEventListener('change', function(e) {
                if (e.target.dataset.campo === 'apostador_nome') sugerirApostador(e.target.value);
            });

            cardsRodada.addEventListener('click', function(e) {
                const card = e.target.closest('.card-animal');
                if (e.target.closest('.btn-adicionar-aposta')) {
                    novaApostaNoCard(card);
                } else if (e.target.closest('.btn-remover-aposta')) {
                    e.target.closest('.linha-aposta').remove();
                    if (!infoDoCard(card, 'linhas').children.length) adicionarLinhaAposta(card);
                    somarRodada();
                }
            });

            // Enter percorre apostador, valor e LO, abre outra aposta no mesmo animal
            // e, com a linha em branco, segue para o próximo animal (ou para o Salvar)
            formNovaAposta.addEventListener('keydown', function(e) {
                if (e.key !== 'Enter' || !e.target.matches('input')) return;
                e.preventDefault();

                if (e.target === numeroRodada) {
                    novaApostaNoCard(cardsRodada.firstElementChild);
                    return;
                }

                const linha = e.target.closest('.linha-aposta');
                const card = linha.closest('.card-animal');
                const campo = e.target.dataset.campo;
                if (campo === 'apostador_nome' && !apostasDigitadas(card).some(a => a.linha === linha)) {
                    if (card.nextElementSibling) novaApostaNoCard(card.nextElementSibling);
                    else formNovaAposta.querySelector('[type="submit"]').focus();
                } else if (campo === 'apostador_nome') {
                    campoDaLinha(linha, 'valor').focus();
                } else if (campo === 'valor') {
                    campoDaLinha(linha, 'lo').focus();
                } else if (linha.nextElementSibling) {
                    campoDaLinha(linha.nextElementSibling, 'apostador_nome').focus();
                } else {
                    novaApostaNoCard(card);
                }
            });
        }

        // Redesenha a corrida com os dados do servidor (tabela, totais, prêmios e relatórios)
        async function atualizarDetalhesCorrida() {
            const resposta = await fetch(window.location.href, { headers: { 'Accept': 'text/html' } });
            const pagina = new DOMParser().parseFromString(await resposta.text(), 'text/html');
            const novo = pagina.getElementById('detalhes-corrida');
            if (!resposta.ok || !novo) throw new Error('Falha ao atualizar a página.');

            const abertos = [...document.querySelectorAll('[id^="accordion-"]:not(.hidden)')].map(el => el.id);
            document.getElementById('detalhes-corrida').replaceWith(novo);
            abertos.forEach(id => toggleAccordion(id));
        }

        // Envia para o servidor (FormData ou texto JSON); em caso de erro, lança a mensagem a exibir
        async function enviarAposta(url, dados) {
            const headers = {
                'Accept': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            };
            if (typeof dados === 'string') headers['Content-Type'] = 'application/json';

            let resposta;
            try {
                resposta = await fetch(url, { method: 'POST', body: dados, headers });
            } catch (e) {
                throw new Error('Não foi possível concluir. Tente novamente.');
            }
            if (!resposta.ok) {
                const corpo = await resposta.json().catch(() => ({}));
                const mensagens = corpo.errors ? [...new Set(Object.values(corpo.errors).flat())] : [];
                throw new Error(mensagens.join(' ') || 'Não foi possível concluir. Tente novamente.');
            }
        }

        // Atualiza a tabela depois de uma alteração já gravada
        async function atualizarTelasDeAposta() {
            try {
                await atualizarDetalhesCorrida();
            } catch (e) {
                window.location.reload();
            }
        }

        document.getElementById('form-aposta').addEventListener('submit', async function(e) {
            e.preventDefault();
            const botao = this.querySelector('[type="submit"]');
            const erro = document.getElementById('erro-edicao-aposta');
            if (botao.disabled) return;
            botao.disabled = true;
            erro.classList.add('hidden');
            try {
                await enviarAposta(this.action, new FormData(this));
                fecharModalAposta();
                await atualizarTelasDeAposta();
            } catch (err) {
                erro.textContent = err.message;
                erro.classList.remove('hidden');
            } finally {
                botao.disabled = false;
            }
        });

        async function excluirAposta(botao) {
            if (!await confirmar('Tem certeza que deseja excluir esta aposta?', 'Excluir')) return;
            botao.disabled = true;
            const dados = new FormData();
            dados.set('_token', document.querySelector('meta[name="csrf-token"]').content);
            dados.set('_method', 'DELETE');
            try {
                await enviarAposta('/apostas/' + botao.dataset.apostaId, dados);
                await atualizarTelasDeAposta();
            } catch (err) {
                botao.disabled = false;
                avisar(err.message);
            }
        }

        // Função para controlar accordion
        function toggleAccordion(accordionId) {
            const accordion = document.getElementById(accordionId);
            const icon = document.getElementById('icon-' + accordionId);
            
            if (accordion) {
                accordion.classList.toggle('hidden');
                if (icon) {
                    icon.classList.toggle('rotate-180');
                }
            }
        }

        // Função para copiar texto para WhatsApp
        function copiarParaWhatsApp(event) {
            const textoElement = document.getElementById('texto-whatsapp');
            if (!textoElement) return;
            
            const texto = textoElement.textContent;
            const botao = event ? event.target.closest('button') : null;
            
            // Copiar para área de transferência
            navigator.clipboard.writeText(texto).then(function() {
                // Mostrar feedback visual
                if (botao) {
                    const textoOriginal = botao.innerHTML;
                    botao.innerHTML = '<svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg> Copiado!';
                    botao.classList.remove('bg-green-600', 'hover:bg-green-700');
                    botao.classList.add('bg-green-500');
                    
                    setTimeout(function() {
                        botao.innerHTML = textoOriginal;
                        botao.classList.remove('bg-green-500');
                        botao.classList.add('bg-green-600', 'hover:bg-green-700');
                    }, 2000);
                }
            }).catch(function(err) {
                console.error('Erro ao copiar:', err);
                avisar('Erro ao copiar. Tente selecionar o texto manualmente.');
            });
        }

        // Função para copiar prêmios por animal para WhatsApp
        function copiarPremios(event) {
            const textoElement = document.getElementById('texto-premios');
            if (!textoElement) return;
            
            const texto = textoElement.textContent;
            const botao = event ? event.target.closest('button') : null;
            
            // Copiar para área de transferência
            navigator.clipboard.writeText(texto).then(function() {
                // Mostrar feedback visual
                if (botao) {
                    const textoOriginal = botao.innerHTML;
                    botao.innerHTML = '<svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg> Copiado!';
                    botao.classList.remove('bg-blue-600', 'hover:bg-blue-700');
                    botao.classList.add('bg-blue-500');
                    
                    setTimeout(function() {
                        botao.innerHTML = textoOriginal;
                        botao.classList.remove('bg-blue-500');
                        botao.classList.add('bg-blue-600', 'hover:bg-blue-700');
                    }, 2000);
                }
            }).catch(function(err) {
                console.error('Erro ao copiar:', err);
                avisar('Erro ao copiar. Tente selecionar o texto manualmente.');
            });
        }

        // --- Versão / atualizações automáticas ---
        const APP_VERSION = @json($appVersion);
        const VERSION_STORAGE_KEY = 'sistema_apostas_last_seen_version';
        const READY_VERSION_KEY = 'sistema_apostas_update_ready_version';
        const CSRF_TOKEN = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');

        function fecharBanner(id) {
            document.getElementById(id)?.classList.add('hidden');
        }

        function mostrarBanner(id) {
            document.getElementById(id)?.classList.remove('hidden');
        }

        function detectarVersaoRecemInstalada() {
            try {
                const anterior = localStorage.getItem(VERSION_STORAGE_KEY);
                const pronta = localStorage.getItem(READY_VERSION_KEY);

                if (anterior && anterior !== APP_VERSION) {
                    const versaoEl = document.getElementById('banner-installed-version');
                    if (versaoEl) versaoEl.textContent = APP_VERSION;
                    mostrarBanner('banner-update-installed');
                } else if (pronta && pronta === APP_VERSION) {
                    // Atualização aplicada após reinício
                    const versaoEl = document.getElementById('banner-installed-version');
                    if (versaoEl) versaoEl.textContent = APP_VERSION;
                    mostrarBanner('banner-update-installed');
                }

                localStorage.setItem(VERSION_STORAGE_KEY, APP_VERSION);
                if (pronta && pronta === APP_VERSION) {
                    localStorage.removeItem(READY_VERSION_KEY);
                }
            } catch (e) {
                // localStorage indisponível
            }
        }

        function avisarUpdatePronta(version) {
            const versaoEl = document.getElementById('banner-ready-version');
            if (versaoEl) versaoEl.textContent = version || '';
            fecharBanner('banner-update-downloading');
            mostrarBanner('banner-update-ready');
            try {
                if (version) localStorage.setItem(READY_VERSION_KEY, version);
            } catch (e) {}
        }

        function atualizarProgressoDownload(percent) {
            const pct = Math.max(0, Math.min(100, Math.round(percent || 0)));
            const pctEl = document.getElementById('banner-download-percent');
            const barEl = document.getElementById('banner-download-bar');
            if (pctEl) pctEl.textContent = String(pct);
            if (barEl) barEl.style.width = pct + '%';
            mostrarBanner('banner-update-downloading');
        }

        async function reiniciarParaAtualizar() {
            const btn = document.getElementById('btn-reiniciar-atualizar');
            if (btn) {
                btn.disabled = true;
                btn.textContent = 'Reiniciando…';
            }
            try {
                await fetch(@json(route('app.updates.quit-and-install')), {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': CSRF_TOKEN || '',
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                    },
                });
            } catch (e) {
                if (btn) {
                    btn.disabled = false;
                    btn.textContent = 'Reiniciar agora';
                }
                avisar('Não foi possível reiniciar. Feche e abra o aplicativo manualmente.');
            }
        }

        function registrarListenersAtualizacao() {
            if (typeof window.Native === 'undefined' || typeof window.Native.on !== 'function') {
                return;
            }

            window.Native.on('Native\\Desktop\\Events\\AutoUpdater\\UpdateAvailable', (payload) => {
                atualizarProgressoDownload(0);
                const versao = payload?.version;
                if (versao) {
                    const pctEl = document.getElementById('banner-download-percent');
                    if (pctEl) pctEl.textContent = '0';
                }
            });

            window.Native.on('Native\\Desktop\\Events\\AutoUpdater\\DownloadProgress', (payload) => {
                atualizarProgressoDownload(payload?.percent ?? 0);
            });

            window.Native.on('Native\\Desktop\\Events\\AutoUpdater\\UpdateDownloaded', (payload) => {
                avisarUpdatePronta(payload?.version);
            });
        }

        detectarVersaoRecemInstalada();
        registrarListenersAtualizacao();

        // O aplicativo procura atualizações ao abrir; aqui repetimos a busca para quem o deixa aberto
        const INTERVALO_BUSCA_ATUALIZACAO = 60 * 60 * 1000;
        const ULTIMA_BUSCA_KEY = 'sistema_apostas_ultima_busca_atualizacao';

        function buscarAtualizacaoPeriodicamente() {
            const ultima = Number(sessionStorage.getItem(ULTIMA_BUSCA_KEY));
            if (!ultima) {
                sessionStorage.setItem(ULTIMA_BUSCA_KEY, Date.now());
                return;
            }
            if (Date.now() - ultima < INTERVALO_BUSCA_ATUALIZACAO) return;
            sessionStorage.setItem(ULTIMA_BUSCA_KEY, Date.now());
            fetch(@json(route('app.updates.check')), {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': CSRF_TOKEN || '', 'Accept': 'application/json' },
            }).catch(() => {});
        }

        buscarAtualizacaoPeriodicamente();
        setInterval(buscarAtualizacaoPeriodicamente, 60 * 1000);
    </script>
</body>

</html>
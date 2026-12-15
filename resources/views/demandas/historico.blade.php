@extends('layouts.app')

@section('titulo', 'Histórico')
@section('subtitulo')
    {{ $demandas->total() }} {{ $demandas->total() === 1 ? 'demanda concluída' : 'demandas concluídas' }}{{ $filtros !== [] ? ' com estes filtros' : '' }}
@endsection

@section('conteudo')
    @php
        $listaDeEmpresas = $empresasParaFiltro->pluck('nome', 'id')->all();
        $listaDeUsuarios = $usuariosParaFiltro->pluck('nome', 'id')->all();
        $listaDeModulos = $modulosParaFiltro->mapWithKeys(fn ($modulo) => [$modulo => $modulo])->all();
    @endphp

    {{-- Pesquisa por título ou descrição; os filtros de coluna e a ordenação são mantidos. --}}
    @include('componentes.busca-simples', [
        'acao' => route('demandas.historico'),
        'busca' => $filtros['busca'] ?? '',
        'placeholder' => 'Pesquisar no histórico por título, descrição ou solicitante',
        'camposPreservados' => request()->except(['busca', 'page']),
    ])

    @if ($errors->any())
        <p class="mb-3 text-sm text-red-700" role="alert">Filtro inválido: {{ $errors->first() }}</p>
    @endif

    <div class="flex flex-wrap items-start gap-2">
        <div class="min-w-0 flex-1">
            @include('componentes.resumo-dos-filtros', [
                'acao' => route('demandas.historico'),
                'mensagemSemFiltros' => 'Demandas concluídas, das entregues mais recentemente para as mais antigas. Para reabrir, abra a demanda: ela volta ao Acompanhamento.',
            ])
        </div>
        @include('componentes.seletor-de-colunas', ['tabela' => 'historico', 'colunas' => [
            'id' => 'ID', 'tipo' => 'Tipo', 'modulo' => 'Módulo', 'solicitante' => 'Solicitante', 'empresa' => 'Empresa', 'responsavel' => 'Responsável',
            'prioridade' => 'Prioridade', 'criado_em' => 'Criada em', 'concluida_em' => 'Concluída em',
        ]])
    </div>

    <div class="cartao-painel mt-3 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="tabela-padrao tabela-empilhavel tabela-com-filtros" data-colunas-da-tabela="historico">
                <thead>
                    <tr>
                        <x-filtro-coluna data-coluna="id" coluna="id" rotulo="ID" :ordenacao="$ordenacao" />
                        <x-filtro-coluna coluna="titulo" rotulo="Título" :ordenacao="$ordenacao" />
                        <x-filtro-coluna data-coluna="tipo" coluna="tipo" rotulo="Tipo" tipo="lista" chave="tipo" :opcoes="App\Enums\TipoDemanda::opcoes()" :ordenacao="$ordenacao" :filtros="$filtros" />
                        <x-filtro-coluna data-coluna="modulo" coluna="modulo" rotulo="Módulo" tipo="lista" chave="modulo" :opcoes="$listaDeModulos" :ordenacao="$ordenacao" :filtros="$filtros" />
                        <x-filtro-coluna data-coluna="solicitante" coluna="solicitante" rotulo="Solicitante" :ordenacao="$ordenacao" />
                        <x-filtro-coluna data-coluna="empresa" coluna="empresa" rotulo="Empresa" tipo="lista" chave="empresa_id" :opcoes="$listaDeEmpresas" :ordenacao="$ordenacao" :filtros="$filtros" />
                        <x-filtro-coluna data-coluna="responsavel" coluna="responsavel" rotulo="Responsável" tipo="lista" chave="responsavel_id" :opcoes="$listaDeUsuarios" :ordenacao="$ordenacao" :filtros="$filtros" />
                        <x-filtro-coluna data-coluna="prioridade" coluna="prioridade" rotulo="Prioridade" tipo="lista" chave="prioridade" :opcoes="App\Enums\PrioridadeDemanda::opcoes()" :ordenacao="$ordenacao" :filtros="$filtros" />
                        <x-filtro-coluna data-coluna="criado_em" coluna="criado_em" rotulo="Criada em" tipo="periodo" :ordenacao="$ordenacao" :filtros="$filtros" />
                        <x-filtro-coluna data-coluna="concluida_em" coluna="concluida_em" rotulo="Concluída em" tipo="periodo" chave-inicial="concluida_de" chave-final="concluida_ate" :ordenacao="$ordenacao" :filtros="$filtros" />
                        <th class="coluna-de-acoes text-right"><span class="sr-only">Ações</span></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($demandas as $demanda)
                        {{-- A linha inteira abre os detalhes; os botões de ação mantêm a própria função. --}}
                        <tr class="cursor-pointer" data-abrir-modal="{{ route('demandas.show', $demanda) }}">
                            <td data-coluna="id" data-label="ID" class="text-slate-500 tabular-nums">#{{ $demanda->id }}</td>
                            <td class="max-w-xs">
                                <button type="button" class="cursor-pointer text-left font-medium text-slate-900 hover:underline"
                                        data-abrir-modal="{{ route('demandas.show', $demanda) }}">{{ $demanda->titulo }}</button>
                            </td>
                            <td data-coluna="tipo" data-label="Tipo"><x-selo-tipo :tipo="$demanda->tipo" /></td>
                            <td data-coluna="modulo" data-label="Módulo" class="whitespace-nowrap">{{ $demanda->modulo ?? '—' }}</td>
                            <td data-coluna="solicitante" data-label="Solicitante" class="whitespace-nowrap">{{ $demanda->solicitante ?? '—' }}</td>
                            <td data-coluna="empresa" data-label="Empresa" class="whitespace-nowrap">{{ $demanda->empresa->nome }}</td>
                            <td data-coluna="responsavel" data-label="Responsável" class="whitespace-nowrap">{{ $demanda->responsavel->nome }}</td>
                            <td data-coluna="prioridade" data-label="Prioridade"><x-selo-prioridade :prioridade="$demanda->prioridade" /></td>
                            <td data-coluna="criado_em" data-label="Criada em" class="whitespace-nowrap text-slate-600 tabular-nums">{{ $demanda->criado_em->format('d/m/Y') }}</td>
                            <td data-coluna="concluida_em" data-label="Concluída em" class="whitespace-nowrap tabular-nums">
                                {{ $demanda->concluida_em?->format('d/m/Y') }}
                                {{-- Entregue depois do prazo: sinal com texto, nunca só cor. --}}
                                @if ($demanda->prazo && $demanda->concluida_em?->startOfDay()->gt($demanda->prazo))
                                    <span class="ml-1 text-xs text-red-700" title="Prazo era {{ $demanda->prazo->format('d/m/Y') }}">após o prazo</span>
                                @endif
                            </td>
                            <td>
                                <div class="flex justify-end gap-0.5">
                                    @can('delete', $demanda)
                                        <button type="button" class="botao-icone hover:text-red-700" title="Excluir" aria-label="Excluir demanda"
                                                data-acao-remota data-metodo="DELETE" data-url="{{ route('demandas.destroy', $demanda) }}"
                                                data-confirmacao="Excluir a demanda &quot;{{ $demanda->titulo }}&quot;? O histórico de movimentações também será removido.">
                                            <x-icone nome="lixeira" class="size-4" />
                                        </button>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="11" class="py-10 text-center text-slate-500">Nenhuma demanda concluída encontrada.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-4">{{ $demandas->links() }}</div>
@endsection

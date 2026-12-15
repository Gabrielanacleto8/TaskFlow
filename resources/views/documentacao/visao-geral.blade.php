@extends('layouts.app')

@section('titulo', 'Central de Documentação')
@section('subtitulo', 'Documentos, processos e conhecimento da equipe, em um só lugar.')

@section('acoes')
    @if (Route::has('documentacao.pesquisa'))
        <a href="{{ route('documentacao.pesquisa') }}" class="botao botao-secundario"><x-icone nome="pesquisar" class="size-4" /> Pesquisar</a>
    @endif
    @can('create', App\Models\Documento::class)
        <button type="button" class="botao botao-primario" data-abrir-modal="{{ route('documentacao.documentos.create') }}">
            <x-icone nome="mais" class="size-4" /> Novo documento
        </button>
    @endcan
@endsection

@section('conteudo')
    @include('documentacao.partes.filtros', ['acao' => route('documentacao.visao-geral')])

    @php
        $listar = fn (array $parametros = []) => route('documentacao.documentos.index', [...$filtros, ...$parametros]);
        $cartoes = [
            ['Total de documentos', $indicadores['total'], 'documentos', $listar()],
            ['Publicados', $indicadores['publicados'], 'concluir', $listar(['status' => ['publicado']])],
            ['Em elaboração', $indicadores['em_elaboracao'], 'editar', $listar(['status' => ['rascunho', 'rejeitado']])],
            ['Em revisão', $indicadores['em_revisao'], 'olho', $listar(['status' => ['em_revisao']])],
            ['Aguardando aprovação', $indicadores['aguardando_aprovacao'], 'aprovacao', $listar(['status' => ['aguardando_aprovacao']])],
            ['Arquivados', $indicadores['arquivados'], 'arquivar', $listar(['area' => 'arquivados'])],
            ['Atualizados nos últimos '.$diasDeAtualizacaoRecente.' dias', $indicadores['atualizados_recentemente'], 'historico', null],
        ];
        if ($indicadores['processos'] !== null) {
            $cartoes[] = ['Processos cadastrados', $indicadores['processos'], 'processo', Route::has('documentacao.processos.index') ? route('documentacao.processos.index') : null];
        }
        $alertas = [
            ['Revisão vencida', $indicadores['revisao_vencida'], 'text-red-700', 'vencida'],
            ['Revisão nos próximos dias', $indicadores['revisao_proxima'], 'text-amber-700', 'proxima'],
            ['Publicados sem responsável', $indicadores['sem_responsavel'], 'text-amber-700', 'sem_responsavel'],
        ];
    @endphp

    <section aria-labelledby="titulo-indicadores">
        <h2 id="titulo-indicadores" class="sr-only">Indicadores</h2>
        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ($cartoes as [$rotulo, $valor, $icone, $url])
                @if ($url)<a href="{{ $url }}" class="cartao-painel flex items-center gap-3 p-4 transition-colors hover:bg-slate-50">@else<div class="cartao-painel flex items-center gap-3 p-4">@endif
                    <span class="grid size-10 shrink-0 place-items-center rounded-lg bg-slate-100 text-slate-700"><x-icone :nome="$icone" class="size-5" /></span>
                    <span class="min-w-0">
                        <span class="block text-2xl font-semibold tabular-nums">{{ $valor }}</span>
                        <span class="block truncate text-sm text-slate-600">{{ $rotulo }}</span>
                    </span>
                @if ($url)</a>@else</div>@endif
            @endforeach
        </div>
    </section>

    <div class="mt-6 grid gap-6 lg:grid-cols-3">
        <section class="cartao-painel lg:col-span-2" aria-labelledby="titulo-ultimos">
            <div class="flex items-center justify-between border-b border-slate-200 px-4 py-3">
                <h2 id="titulo-ultimos" class="text-sm font-semibold">Últimos documentos modificados</h2>
                <a href="{{ $listar() }}" class="text-sm text-slate-600 hover:underline">Ver todos</a>
            </div>
            <ul class="divide-y divide-slate-200">
                @forelse ($ultimosModificados as $documento)
                    <li>
                        <a href="{{ route('documentacao.documentos.show', $documento) }}" class="flex flex-wrap items-center gap-x-3 gap-y-1 px-4 py-3 hover:bg-slate-50">
                            <x-icone nome="documento" class="size-4 text-slate-500" />
                            <span class="min-w-0 flex-1 truncate font-medium">{{ $documento->titulo }}</span>
                            <x-documentacao.selo-status :status="$documento->status" />
                            <span class="w-full pl-7 text-xs text-slate-500 sm:w-auto sm:pl-0">
                                {{ $documento->tipo->rotulo() }}@if ($documento->categoria) · {{ $documento->categoria->nome }}@endif
                                · {{ $documento->atualizado_em?->diffForHumans() }}
                            </span>
                        </a>
                    </li>
                @empty
                    <li class="px-4 py-10 text-center text-sm text-slate-500">Nenhum documento encontrado.</li>
                @endforelse
            </ul>
        </section>

        <section class="cartao-painel" aria-labelledby="titulo-alertas">
            <div class="border-b border-slate-200 px-4 py-3">
                <h2 id="titulo-alertas" class="text-sm font-semibold">Revisão periódica</h2>
            </div>
            <ul class="divide-y divide-slate-200">
                @foreach ($alertas as [$rotulo, $valor, $cor, $chave])
                    <li>
                        @php $url = Route::has('documentacao.revisoes') ? route('documentacao.revisoes', ['situacao' => $chave]) : null; @endphp
                        @if ($url)<a href="{{ $url }}" class="flex items-center justify-between gap-3 px-4 py-3 hover:bg-slate-50">@else<div class="flex items-center justify-between gap-3 px-4 py-3">@endif
                            <span class="flex items-center gap-2 text-sm">
                                <x-icone nome="alerta" class="size-4 {{ $valor > 0 ? $cor : 'text-slate-400' }}" />{{ $rotulo }}
                            </span>
                            <span class="font-semibold tabular-nums {{ $valor > 0 ? $cor : 'text-slate-500' }}">{{ $valor }}</span>
                        @if ($url)</a>@else</div>@endif
                    </li>
                @endforeach
            </ul>
            <p class="border-t border-slate-200 px-4 py-3 text-xs text-slate-500">
                Documentos vencidos continuam publicados: o alerta só indica que o conteúdo precisa ser conferido.
            </p>
        </section>
    </div>
@endsection

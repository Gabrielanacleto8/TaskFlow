@extends('layouts.app')

@section('titulo', $processo->nome)
@section('subtitulo')
    {{ $processo->empresa?->nome ?? 'Todas as empresas' }}@if ($processo->departamento) · {{ $processo->departamento }}@endif · Responsável: {{ $processo->responsavel->nome }}
@endsection

@section('acoes')
    @can('create', App\Models\Fluxograma::class)
        <a href="{{ route('documentacao.fluxogramas.create', ['processo' => $processo->id]) }}" class="botao botao-secundario"><x-icone nome="fluxograma" class="size-4" /> Novo fluxograma</a>
    @endcan
    @can('update', $processo)
        <a href="{{ route('documentacao.processos.edit', $processo) }}" class="botao botao-primario"><x-icone nome="editar" class="size-4" /> Editar</a>
    @endcan
@endsection

@php
    $secoes = [
        'descricao' => 'Descrição', 'objetivo' => 'Objetivo', 'prerequisitos' => 'Pré-requisitos',
        'regras_de_execucao' => 'Regras de execução', 'condicoes' => 'Condições', 'resultado_esperado' => 'Resultado esperado',
    ];
    $podeEditar = Gate::allows('update', $processo);
@endphp

@section('conteudo')
    <div class="grid gap-6 xl:grid-cols-[minmax(0,1fr)_18rem]">
        <div class="min-w-0 space-y-6">
            <section aria-labelledby="titulo-etapas">
                <div class="mb-3 flex items-center justify-between">
                    <h2 id="titulo-etapas" class="text-base font-semibold">Etapas</h2>
                    @if ($podeEditar)
                        <button type="button" class="botao botao-secundario" data-abrir-modal="{{ route('documentacao.processos.etapas.create', $processo) }}"><x-icone nome="mais" class="size-4" /> Etapa</button>
                    @endif
                </div>
                @if ($processo->etapas->isEmpty())
                    <p class="rounded-xl border border-dashed border-line-strong px-6 py-8 text-center text-sm text-ink-subtle">Nenhuma etapa cadastrada.</p>
                @else
                    <ol class="space-y-2" @if ($podeEditar) data-etapas-ordenaveis data-url-reordenar="{{ route('documentacao.processos.etapas.reordenar', $processo) }}" @endif>
                        @foreach ($processo->etapas as $etapa)
                            <li class="cartao-painel flex gap-3 p-4" data-etapa-id="{{ $etapa->id }}">
                                @if ($podeEditar)
                                    <button type="button" class="botao-icone cursor-grab self-start" data-alca-etapa title="Arrastar para reordenar" aria-label="Arrastar a etapa {{ $etapa->ordem }}">
                                        <x-icone nome="arrastar" class="size-4" />
                                    </button>
                                @endif
                                <span class="grid size-7 shrink-0 place-items-center rounded-full bg-primary text-xs font-semibold text-on-primary tabular-nums" data-numero-etapa>{{ $etapa->ordem }}</span>
                                <div class="min-w-0 flex-1">
                                    <h3 class="font-medium">{{ $etapa->titulo }}</h3>
                                    <p class="mt-0.5 text-xs text-ink-subtle">
                                        {{ $etapa->responsavel?->nome ?? 'Sem responsável' }}@if ($etapa->prazo_em_dias !== null) · Prazo: {{ $etapa->prazo_em_dias }} {{ $etapa->prazo_em_dias === 1 ? 'dia' : 'dias' }}@endif
                                    </p>
                                    @if ($etapa->descricao)<p class="mt-2 text-sm whitespace-pre-line text-ink-muted">{{ $etapa->descricao }}</p>@endif
                                    @if ($etapa->observacoes)<p class="mt-2 rounded-lg bg-amber-50 px-3 py-2 text-sm whitespace-pre-line text-amber-900">{{ $etapa->observacoes }}</p>@endif
                                    @if ($etapa->documentos->isNotEmpty())
                                        <ul class="mt-2 flex flex-wrap gap-2">
                                            @foreach ($etapa->documentos as $documento)
                                                <li><a href="{{ route('documentacao.documentos.show', $documento) }}" class="selo bg-subtle text-ink-muted hover:bg-subtle"><x-icone nome="documento" class="size-3" />{{ $documento->titulo }}</a></li>
                                            @endforeach
                                        </ul>
                                    @endif
                                </div>
                                @if ($podeEditar)
                                    <div class="flex shrink-0 gap-0.5 self-start">
                                        <button type="button" class="botao-icone" title="Editar etapa" aria-label="Editar etapa {{ $etapa->ordem }}" data-abrir-modal="{{ route('documentacao.processos.etapas.edit', [$processo, $etapa]) }}"><x-icone nome="editar" class="size-4" /></button>
                                        <button type="button" class="botao-icone hover:text-danger" title="Excluir etapa" aria-label="Excluir etapa {{ $etapa->ordem }}"
                                                data-acao-remota data-metodo="DELETE" data-url="{{ route('documentacao.processos.etapas.destroy', [$processo, $etapa]) }}"
                                                data-confirmacao="Excluir a etapa &quot;{{ $etapa->titulo }}&quot;?"><x-icone nome="lixeira" class="size-4" /></button>
                                    </div>
                                @endif
                            </li>
                        @endforeach
                    </ol>
                @endif
            </section>

            @foreach ($secoes as $campo => $rotulo)
                @if ($processo->{$campo})
                    <section>
                        <h2 class="mb-1 text-sm font-semibold">{{ $rotulo }}</h2>
                        <p class="text-sm whitespace-pre-line text-ink-muted">{{ $processo->{$campo} }}</p>
                    </section>
                @endif
            @endforeach
        </div>

        <aside class="space-y-4">
            <section class="cartao-painel p-4 text-sm">
                <p class="mb-3"><span class="selo {{ $processo->status->classesVisuais() }}">{{ $processo->status->rotulo() }}</span></p>
                <dl class="space-y-2">
                    <div><dt class="text-xs text-ink-subtle">Participantes</dt><dd>{{ $processo->participantes->pluck('nome')->implode(', ') ?: '—' }}</dd></div>
                    <div><dt class="text-xs text-ink-subtle">Criado em</dt><dd class="tabular-nums">{{ $processo->criado_em?->format('d/m/Y H:i') }}</dd></div>
                    <div><dt class="text-xs text-ink-subtle">Atualizado em</dt><dd class="tabular-nums">{{ $processo->atualizado_em?->format('d/m/Y H:i') }}</dd></div>
                </dl>
            </section>
            <section class="cartao-painel p-4 text-sm">
                <h2 class="mb-2 font-semibold">Documentos relacionados</h2>
                <ul class="space-y-1">
                    @forelse ($processo->documentos as $documento)
                        <li><a href="{{ route('documentacao.documentos.show', $documento) }}" class="hover:underline">{{ $documento->titulo }}</a></li>
                    @empty
                        <li class="text-ink-subtle">Nenhum.</li>
                    @endforelse
                </ul>
                <h2 class="mt-4 mb-2 font-semibold">Fluxogramas</h2>
                <ul class="space-y-1">
                    @forelse ($processo->fluxogramas as $fluxograma)
                        <li><a href="{{ route('documentacao.fluxogramas.show', $fluxograma) }}" class="hover:underline">{{ $fluxograma->nome }}</a></li>
                    @empty
                        <li class="text-ink-subtle">Nenhum.</li>
                    @endforelse
                </ul>
                <h2 class="mt-4 mb-2 font-semibold">Demandas relacionadas</h2>
                <ul class="space-y-1">
                    @forelse ($processo->demandas as $demanda)
                        <li><a href="{{ route('demandas.show', $demanda) }}" class="hover:underline"><span class="text-ink-subtle">#{{ $demanda->id }}</span> {{ $demanda->titulo }}</a></li>
                    @empty
                        <li class="text-ink-subtle">Nenhuma.</li>
                    @endforelse
                </ul>
            </section>
            @can('delete', $processo)
                <button type="button" class="botao botao-perigo w-full" data-acao-remota data-metodo="DELETE" data-url="{{ route('documentacao.processos.destroy', $processo) }}"
                        data-confirmacao="Excluir o processo &quot;{{ $processo->nome }}&quot; e todas as etapas? Os documentos não são excluídos.">Excluir processo</button>
            @endcan
        </aside>
    </div>
@endsection

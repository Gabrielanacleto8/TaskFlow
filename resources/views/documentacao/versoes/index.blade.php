@extends('layouts.app')

@section('titulo', 'Versões e decisões')
@section('subtitulo')
    <a href="{{ route('documentacao.documentos.show', $documento) }}" class="underline">{{ $documento->titulo }}</a>
@endsection

@section('acoes')
    @if ($versoes->count() > 1 || ($versoes->isNotEmpty() && $podeVerRascunho))
        <a href="{{ route('documentacao.versoes.comparar', $documento) }}" class="botao botao-secundario"><x-icone nome="comparar" class="size-4" /> Comparar</a>
    @endif
@endsection

@section('conteudo')
    <div class="grid gap-6 lg:grid-cols-2">
        <section class="cartao-painel" aria-labelledby="titulo-versoes">
            <h2 id="titulo-versoes" class="border-b border-line px-4 py-3 text-sm font-semibold">Versões publicadas</h2>
            <ul class="divide-y divide-line">
                @forelse ($versoes as $versao)
                    <li class="flex flex-wrap items-center gap-3 px-4 py-3">
                        <span class="grid size-8 place-items-center rounded-lg bg-subtle text-xs font-semibold tabular-nums">v{{ $versao->numero }}</span>
                        <div class="min-w-0 flex-1">
                            <a href="{{ route('documentacao.versoes.show', [$documento, $versao]) }}" class="font-medium hover:underline">{{ $versao->titulo }}</a>
                            @if ($versao->id === $documento->versao_publicada_id)<span class="selo ml-1 bg-emerald-100 text-emerald-800">Atual</span>@endif
                            <p class="text-xs text-ink-subtle">Aprovada por {{ $versao->usuario?->nome ?? '—' }} em {{ $versao->criado_em?->format('d/m/Y H:i') }}</p>
                            @if ($versao->observacao)<p class="mt-1 text-xs text-ink-muted">{{ $versao->observacao }}</p>@endif
                        </div>
                        @can('update', $documento)
                            @if ($versao->id !== $documento->versao_publicada_id || $documento->temAlteracoesNaoPublicadas())
                                <button type="button" class="botao botao-secundario px-3 py-1.5 text-xs" data-acao-remota data-metodo="POST"
                                        data-url="{{ route('documentacao.versoes.restaurar', [$documento, $versao]) }}"
                                        data-confirmacao="Trazer o conteúdo da versão {{ $versao->numero }} para o rascunho? O rascunho atual será substituído; as versões publicadas não mudam.">Restaurar</button>
                            @endif
                        @endcan
                    </li>
                @empty
                    <li class="px-4 py-8 text-center text-sm text-ink-subtle">Nenhuma versão publicada ainda.</li>
                @endforelse
            </ul>
        </section>

        <section class="cartao-painel" aria-labelledby="titulo-historico">
            <h2 id="titulo-historico" class="border-b border-line px-4 py-3 text-sm font-semibold">Histórico de decisões</h2>
            <ol class="divide-y divide-line">
                @forelse ($historico as $registro)
                    <li class="px-4 py-3 text-sm">
                        <p class="font-medium">{{ $registro->acao->rotulo() }}@if ($registro->versao) <span class="font-normal text-ink-subtle">(versão {{ $registro->versao->numero }})</span>@endif</p>
                        <p class="text-xs text-ink-subtle">{{ $registro->usuario?->nome ?? '—' }} · {{ $registro->registrado_em?->format('d/m/Y H:i') }}
                            @if ($registro->status_anterior && $registro->status_novo && $registro->status_anterior !== $registro->status_novo)
                                · {{ $registro->status_anterior->rotulo() }} → {{ $registro->status_novo->rotulo() }}
                            @endif
                        </p>
                        @if ($registro->observacao)<p class="mt-1 rounded-lg bg-canvas px-3 py-2 text-ink-muted">{{ $registro->observacao }}</p>@endif
                    </li>
                @empty
                    <li class="px-4 py-8 text-center text-sm text-ink-subtle">Sem registros.</li>
                @endforelse
            </ol>
        </section>
    </div>
@endsection

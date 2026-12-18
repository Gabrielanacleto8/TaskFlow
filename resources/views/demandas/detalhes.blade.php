@extends(request()->ajax() ? 'layouts.modal' : 'layouts.app')

{{-- O título da janela é o nome da demanda; o número vai no sobretítulo. --}}
@section('titulo', $demanda->titulo)
@section('classes_da_raiz', 'ds modal-demanda')
@section('classes_do_corpo', 'px-6 pb-6')

@php
    $sobretitulo = 'Demanda #'.$demanda->id.($demanda->modulo ? ' · '.$demanda->modulo : '');
    $quantidadeDeMovimentacoes = $demanda->historicoMovimentacoes->count();
@endphp

@section('cabecalho')
    <header class="px-6 pt-5">
        <p class="text-overline text-ink-subtle uppercase">{{ $sobretitulo }}</p>
        <h2 id="titulo-modal" class="mt-1 pr-10 text-title-lg break-words">{{ $demanda->titulo }}</h2>
        @include('demandas.partes.resumo-da-demanda')
    </header>
@endsection

@section('conteudo')
    <div @class(['ds' => ! request()->ajax()]) data-abas>
        @unless (request()->ajax())
            {{-- Página aberta diretamente (sem modal): o título já está no cabeçalho da página. --}}
            <div class="mb-4">
                <p class="text-overline text-ink-subtle uppercase">{{ $sobretitulo }}</p>
                @include('demandas.partes.resumo-da-demanda')
            </div>
        @endunless

        {{-- Abas: detalhes, histórico de movimentações e documentação vinculada. --}}
        <div role="tablist" aria-label="Seções da demanda" class="sticky top-0 z-10 flex gap-6 border-b border-line bg-surface pt-4">
            <button type="button" role="tab" id="aba-detalhes" aria-controls="painel-detalhes" aria-selected="true"
                    class="ds-aba" data-aba="painel-detalhes">Detalhes</button>
            <button type="button" role="tab" id="aba-historico" aria-controls="painel-historico" aria-selected="false" tabindex="-1"
                    class="ds-aba" data-aba="painel-historico">
                Histórico <span class="ds-contador">{{ $quantidadeDeMovimentacoes }}</span>
            </button>
            @if ($documentacao)
                <button type="button" role="tab" id="aba-documentacao" aria-controls="painel-documentacao" aria-selected="false" tabindex="-1"
                        class="ds-aba" data-aba="painel-documentacao">
                    Documentação <span class="ds-contador">{{ $documentacao['documentos']->count() + $documentacao['processos']->count() }}</span>
                </button>
            @endif
        </div>

        <div role="tabpanel" id="painel-detalhes" aria-labelledby="aba-detalhes" class="pt-5">
            <section aria-labelledby="titulo-descricao" class="rounded-card border border-line bg-subtle/60 px-4 py-3.5">
                <h3 id="titulo-descricao" class="mb-2 flex items-center gap-1.5 text-overline text-ink-muted uppercase">
                    <x-icone nome="documento" traco="2" class="size-3.5" />Descrição
                </h3>
                @if ($demanda->descricao)
                    <p class="text-[0.9375rem] leading-6 whitespace-pre-line text-ink">{{ $demanda->descricao }}</p>
                @else
                    <p class="text-body text-ink-subtle">Sem descrição.</p>
                @endif
            </section>

            @if ($demanda->imagens->isNotEmpty())
                <section aria-labelledby="titulo-imagens" class="mt-6">
                    <h3 id="titulo-imagens" class="mb-3 text-overline text-ink-subtle uppercase">Imagens · {{ $demanda->imagens->count() }}</h3>
                    <ul class="grid grid-cols-3 gap-2 sm:grid-cols-4">
                        @foreach ($demanda->imagens as $imagem)
                            @php $enderecoDaImagem = route('demandas.imagens.show', [$demanda, $imagem]); @endphp
                            <li class="group/imagem relative aspect-square overflow-hidden rounded-botao border border-line bg-subtle">
                                {{-- Abre a imagem no tamanho original em outra aba. --}}
                                <a href="{{ $enderecoDaImagem }}" target="_blank" rel="noopener" title="{{ $imagem->nome_original }}" class="block size-full">
                                    <img src="{{ $enderecoDaImagem }}" alt="{{ $imagem->nome_original }}" loading="lazy" class="size-full object-cover transition-opacity hover:opacity-90">
                                </a>
                                @can('update', $demanda)
                                    <button type="button" title="Excluir imagem" aria-label="Excluir imagem {{ $imagem->nome_original }}"
                                            class="absolute top-1 right-1 flex size-7 cursor-pointer items-center justify-center rounded-full bg-black/60 text-[#fff] hover:bg-black/80 sm:opacity-0 sm:group-hover/imagem:opacity-100 sm:focus-visible:opacity-100"
                                            data-acao-remota data-metodo="DELETE" data-url="{{ route('demandas.imagens.destroy', [$demanda, $imagem]) }}"
                                            data-confirmacao="Excluir a imagem &quot;{{ $imagem->nome_original }}&quot;?" data-rotulo-confirmacao="Excluir definitivamente">
                                        <x-icone nome="lixeira" traco="2" class="size-3.5" />
                                    </button>
                                @endcan
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif

            {{-- Linha de auditoria. --}}
            <div class="mt-6 flex flex-wrap gap-x-5 gap-y-2 border-t border-line pt-4 text-caption text-ink-subtle">
                <p class="inline-flex items-center gap-1.5">
                    <x-icone nome="relogio" traco="2" class="size-3.5" />
                    <span>Criada em <span class="font-medium text-ink-muted tabular-nums">{{ $demanda->criado_em?->format('d/m/Y \à\s H:i') }}</span></span>
                </p>
                <p class="inline-flex items-center gap-1.5">
                    <x-icone nome="historico" traco="2" class="size-3.5" />
                    <span>Atualizada em <span class="font-medium text-ink-muted tabular-nums">{{ $demanda->atualizado_em?->format('d/m/Y \à\s H:i') }}</span></span>
                </p>
                @if ($demanda->concluida_em)
                    <p class="inline-flex items-center gap-1.5">
                        <x-icone nome="concluir" traco="2" class="size-3.5" />
                        <span>Concluída em <span class="font-medium text-ink-muted tabular-nums">{{ $demanda->concluida_em->format('d/m/Y \à\s H:i') }}</span></span>
                    </p>
                @endif
            </div>
        </div>

        @if ($documentacao)
            <div class="[&>[role=tabpanel]]:pt-5">
                @include('demandas.partes.documentacao')
            </div>
        @endif

        <div role="tabpanel" id="painel-historico" aria-labelledby="aba-historico" class="pt-5" hidden>
            <ol class="space-y-4 border-l border-line pl-4">
                @forelse ($demanda->historicoMovimentacoes as $movimentacao)
                    <li class="relative">
                        <span class="absolute top-2 -left-5.25 size-2 rounded-full bg-line-strong ring-2 ring-surface" aria-hidden="true"></span>
                        <div class="flex flex-wrap items-center gap-1.5">
                            @if ($movimentacao->status_anterior)
                                <x-demanda.status :status="$movimentacao->status_anterior" />
                                <span class="text-ink-subtle" aria-label="para">→</span>
                            @else
                                <span class="text-body text-ink-muted">Criada como</span>
                            @endif
                            <x-demanda.status :status="$movimentacao->status_novo" />
                        </div>
                        <p class="mt-1 text-caption text-ink-subtle">
                            {{ $movimentacao->usuario->nome }} · <span class="tabular-nums">{{ $movimentacao->movimentado_em->format('d/m/Y \à\s H:i') }}</span>
                        </p>
                    </li>
                @empty
                    <li class="text-body text-ink-subtle">Nenhuma movimentação registrada.</li>
                @endforelse
            </ol>
        </div>
    </div>
@endsection

@section('rodape')
    <div @class(['flex w-full flex-wrap items-center gap-2', 'ds' => ! request()->ajax()])>
        @can('delete', $demanda)
            <button type="button" class="ds-botao ds-botao-perigo-fantasma -ml-2 px-3"
                    data-acao-remota data-metodo="DELETE" data-url="{{ route('demandas.destroy', $demanda) }}"
                    data-confirmacao="Excluir esta demanda? O histórico de movimentações também será removido."
                    data-rotulo-confirmacao="Excluir definitivamente">
                <x-icone nome="lixeira" traco="2" class="size-4" />Excluir
            </button>
        @endcan

        <span class="flex-1" aria-hidden="true"></span>

        @can('update', $demanda)
            <button type="button" class="ds-botao ds-botao-secundario" data-abrir-modal="{{ route('demandas.edit', $demanda) }}">
                <x-icone nome="editar" traco="2" class="size-4" />Editar
            </button>
            @if ($demanda->status->estaConcluida())
                <button type="button" class="ds-botao ds-botao-secundario"
                        data-acao-remota data-metodo="PATCH" data-url="{{ route('demandas.reabrir', $demanda) }}"
                        data-confirmacao="Reabrir a demanda &quot;{{ $demanda->titulo }}&quot;? Ela volta para o Acompanhamento, em &quot;A fazer&quot;.">
                    <x-icone nome="reabrir" traco="2" class="size-4" />Reabrir
                </button>
            @else
                <button type="button" class="ds-botao ds-botao-primario"
                        data-acao-remota data-metodo="PATCH" data-url="{{ route('demandas.concluir', $demanda) }}">
                    <x-icone nome="concluir" traco="2" class="size-4" />Finalizar demanda
                </button>
            @endif
        @endcan
    </div>
@endsection

{{-- Rodapé da tabela de demandas: "Mostrando 1–10 de N demandas", itens por página e páginas (atual em botão primary de 28px). --}}
@if ($paginator->total() > 0)
    @php
        $classesDaPagina = 'inline-flex h-7 min-w-7 items-center justify-center rounded-botao px-2 text-label tabular-nums';
        $classesDoLink = $classesDaPagina.' text-ink-muted hover:bg-subtle hover:text-ink';
        $classesDaAtual = $classesDaPagina.' bg-primary text-on-primary';
        $classesDesabilitada = $classesDaPagina.' text-ink-subtle opacity-50';
        $total = $paginator->total();
    @endphp
    <nav role="navigation" aria-label="Paginação" class="flex flex-wrap items-center justify-between gap-3 border-t border-line px-4 py-2.5 text-caption text-ink-subtle">
        <div class="flex flex-wrap items-center gap-x-4 gap-y-1">
            <p>Mostrando <span class="tabular-nums">{{ $paginator->firstItem() }}–{{ $paginator->lastItem() }}</span> de <span class="tabular-nums">{{ $total }}</span> {{ $total === 1 ? 'demanda' : 'demandas' }}</p>
            <p class="flex items-center gap-1">
                <span>Por página:</span>
                @foreach (config('taskflow.opcoes_de_itens_por_pagina') as $opcao)
                    @if ($opcao === $paginator->perPage())
                        <span class="{{ $classesDaAtual }}" aria-current="true">{{ $opcao }}</span>
                    @else
                        <a href="{{ request()->fullUrlWithQuery(['por_pagina' => $opcao, 'page' => null]) }}" class="{{ $classesDoLink }}"
                           aria-label="Exibir {{ $opcao }} demandas por página">{{ $opcao }}</a>
                    @endif
                @endforeach
            </p>
        </div>

        @if ($paginator->hasPages())
            <ul class="flex flex-wrap items-center gap-1">
                <li>
                    @if ($paginator->onFirstPage())
                        <span class="{{ $classesDesabilitada }}" aria-disabled="true">‹<span class="sr-only"> Anterior</span></span>
                    @else
                        <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="{{ $classesDoLink }}" aria-label="Página anterior">‹</a>
                    @endif
                </li>
                @foreach ($elements as $elemento)
                    @if (is_string($elemento))
                        <li><span class="{{ $classesDesabilitada }}" aria-disabled="true">{{ $elemento }}</span></li>
                    @endif
                    @if (is_array($elemento))
                        @foreach ($elemento as $numero => $endereco)
                            <li>
                                @if ($numero == $paginator->currentPage())
                                    <span class="{{ $classesDaAtual }}" aria-current="page">{{ $numero }}</span>
                                @else
                                    <a href="{{ $endereco }}" class="{{ $classesDoLink }}" aria-label="Ir para a página {{ $numero }}">{{ $numero }}</a>
                                @endif
                            </li>
                        @endforeach
                    @endif
                @endforeach
                <li>
                    @if ($paginator->hasMorePages())
                        <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="{{ $classesDoLink }}" aria-label="Próxima página">›</a>
                    @else
                        <span class="{{ $classesDesabilitada }}" aria-disabled="true">›<span class="sr-only"> Próxima</span></span>
                    @endif
                </li>
            </ul>
        @endif
    </nav>
@endif

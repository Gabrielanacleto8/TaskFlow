{{-- Paginação no padrão visual do projeto Clinic, com os textos em português.
     Fica sempre visível quando há registros: contador, seletor de itens por página e,
     havendo mais de uma página, os links de navegação. --}}
@if ($paginator->total() > 0)
    @php
        $classesDaPagina = 'inline-flex min-w-9 items-center justify-center rounded-lg border px-2.5 py-1.5 text-sm tabular-nums';
        $classesDoLink = $classesDaPagina.' border-slate-200 bg-white text-slate-700 hover:bg-slate-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-slate-700';
        $classesDaAtual = $classesDaPagina.' border-brand bg-brand font-medium text-on-brand';
        $classesDesabilitada = $classesDaPagina.' border-slate-100 text-slate-400';
        $opcoesPorPagina = config('taskflow.opcoes_de_itens_por_pagina');
    @endphp
    <nav role="navigation" aria-label="Paginação" class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-x-4 gap-y-2 text-sm text-slate-600">
            <p>Mostrando {{ $paginator->firstItem() }} a {{ $paginator->lastItem() }} de {{ $paginator->total() }}</p>

            <div class="flex items-center gap-1">
                <span>Por página:</span>
                @foreach ($opcoesPorPagina as $opcao)
                    @if ($opcao === $paginator->perPage())
                        <span class="{{ $classesDaAtual }}" aria-current="true">{{ $opcao }}</span>
                    @else
                        <a href="{{ request()->fullUrlWithQuery(['por_pagina' => $opcao, 'page' => null]) }}" class="{{ $classesDoLink }}"
                           aria-label="Exibir {{ $opcao }} itens por página">{{ $opcao }}</a>
                    @endif
                @endforeach
            </div>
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

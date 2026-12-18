{{--
    Paginação das tabelas (estilo grade de dados): "1–25 de 40", "Por página" (campo de seleção) e
    os botões primeira / anterior / páginas / próxima / última. Fica visível sempre que há registros.
--}}
@if ($paginator->total() > 0)
    @php
        // Demais parâmetros da URL seguem no formulário do "Por página" (filtros, busca e ordenação).
        $camposOcultos = [];
        foreach (request()->except(['page', 'por_pagina']) as $nome => $valor) {
            foreach ((array) $valor as $item) {
                if (is_scalar($item)) {
                    $camposOcultos[] = ['nome' => is_array($valor) ? $nome.'[]' : $nome, 'valor' => (string) $item];
                }
            }
        }
        $opcoesPorPagina = config('taskflow.opcoes_de_itens_por_pagina');
        if (! in_array($paginator->perPage(), $opcoesPorPagina, true)) {
            $opcoesPorPagina = collect([...$opcoesPorPagina, $paginator->perPage()])->sort()->values()->all();
        }
        $idDoSeletor = 'por-pagina-'.$paginator->getPageName();
    @endphp
    <nav role="navigation" aria-label="Paginação" class="flex flex-wrap items-center justify-between gap-3 text-caption text-ink-muted">
        <div class="flex flex-wrap items-center gap-x-4 gap-y-2">
            <p class="tabular-nums">{{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} de {{ $paginator->total() }}</p>

            <form method="GET" action="{{ request()->url() }}" class="flex items-center gap-2">
                @foreach ($camposOcultos as $campo)
                    <input type="hidden" name="{{ $campo['nome'] }}" value="{{ $campo['valor'] }}">
                @endforeach
                <label for="{{ $idDoSeletor }}">Por página</label>
                <select id="{{ $idDoSeletor }}" name="por_pagina" class="ds-select tabular-nums" data-enviar-ao-alterar>
                    @foreach ($opcoesPorPagina as $opcao)
                        <option value="{{ $opcao }}" @selected($opcao === $paginator->perPage())>{{ $opcao }}</option>
                    @endforeach
                </select>
                <noscript><button type="submit" class="ds-botao-fantasma">Aplicar</button></noscript>
            </form>
        </div>

        @if ($paginator->hasPages())
            <ul class="flex items-center gap-1">
                <li>
                    <a href="{{ $paginator->url(1) }}" class="ds-pagina" aria-label="Primeira página" @if ($paginator->onFirstPage()) aria-disabled="true" tabindex="-1" @endif>
                        <x-icone nome="primeira" traco="2" class="size-4" />
                    </a>
                </li>
                <li>
                    <a href="{{ $paginator->previousPageUrl() ?? '#' }}" rel="prev" class="ds-pagina" aria-label="Página anterior" @if ($paginator->onFirstPage()) aria-disabled="true" tabindex="-1" @endif>
                        <x-icone nome="anterior" traco="2" class="size-4" />
                    </a>
                </li>

                @foreach ($elements as $elemento)
                    @if (is_string($elemento))
                        <li><span class="ds-pagina" aria-disabled="true">{{ $elemento }}</span></li>
                    @endif

                    @if (is_array($elemento))
                        @foreach ($elemento as $numero => $endereco)
                            <li>
                                @if ($numero == $paginator->currentPage())
                                    <span class="ds-pagina" aria-current="page">{{ $numero }}</span>
                                @else
                                    <a href="{{ $endereco }}" class="ds-pagina" aria-label="Ir para a página {{ $numero }}">{{ $numero }}</a>
                                @endif
                            </li>
                        @endforeach
                    @endif
                @endforeach

                <li>
                    <a href="{{ $paginator->nextPageUrl() ?? '#' }}" rel="next" class="ds-pagina" aria-label="Próxima página" @unless ($paginator->hasMorePages()) aria-disabled="true" tabindex="-1" @endunless>
                        <x-icone nome="proxima" traco="2" class="size-4" />
                    </a>
                </li>
                <li>
                    <a href="{{ $paginator->url($paginator->lastPage()) }}" class="ds-pagina" aria-label="Última página" @unless ($paginator->hasMorePages()) aria-disabled="true" tabindex="-1" @endunless>
                        <x-icone nome="ultima" traco="2" class="size-4" />
                    </a>
                </li>
            </ul>
        @endif
    </nav>
@endif

{{--
    Título de coluna da tabela de demandas.
    - Com painel de filtro ($filtravel): o título é um botão que abre o painel "filtro-coluna-{coluna}" (que também ordena).
      O funil de 12px só aparece no hover/foco; com filtro ativo, título e funil (preenchido) ficam em status-doing.
    - Sem painel: o título é um link que alterna a ordenação.
    - $setas: link extra com o ícone de setas, que alterna a ordenação (ex.: Prazo).
--}}
@props(['rotulo', 'coluna', 'ordenacao', 'filtravel' => false, 'chaves' => [], 'filtros' => [], 'setas' => false])

@php
    $estaOrdenada = $ordenacao['coluna'] === $coluna;
    $direcaoAtual = $ordenacao['direcao'];
    $proximaDirecao = $estaOrdenada && $direcaoAtual === 'asc' ? 'desc' : 'asc';
    $urlDeOrdenacao = request()->url().'?'.http_build_query([...request()->except('page'), 'ordenar' => $coluna, 'direcao' => $proximaDirecao]);
    $filtroAtivo = collect($chaves)->contains(fn ($chave) => filled($filtros[$chave] ?? null));
    $seta = $estaOrdenada ? ($direcaoAtual === 'asc' ? '↑' : '↓') : null;
@endphp

<th {{ $attributes }} scope="col" @if ($estaOrdenada) aria-sort="{{ $direcaoAtual === 'asc' ? 'ascending' : 'descending' }}" @endif>
    <span class="inline-flex items-center gap-1">
        @if ($filtravel)
            <button type="button" class="ds-titulo-coluna" popovertarget="filtro-coluna-{{ $coluna }}" @if ($filtroAtivo) data-filtro-ativo @endif
                    aria-label="{{ $rotulo }}: filtrar e ordenar{{ $filtroAtivo ? ' (filtro ativo)' : '' }}">
                {{ $rotulo }}
                @if ($seta && ! $setas)<span aria-hidden="true">{{ $seta }}</span>@endif
                <x-icone nome="filtro" traco="2" class="ds-funil size-3 {{ $filtroAtivo ? 'fill-current' : '' }}" />
            </button>
        @else
            <a href="{{ $urlDeOrdenacao }}" class="ds-titulo-coluna" aria-label="Ordenar por {{ mb_strtolower($rotulo) }}">
                {{ $rotulo }}
                @if ($seta)<span aria-hidden="true">{{ $seta }}</span>@endif
            </a>
        @endif

        @if ($setas)
            <a href="{{ $urlDeOrdenacao }}" @class(['ds-titulo-coluna px-0.5', 'text-ink' => $estaOrdenada])
               aria-label="Ordenar por {{ mb_strtolower($rotulo) }}" title="Ordenar por {{ mb_strtolower($rotulo) }}">
                @if ($seta)
                    <span aria-hidden="true">{{ $seta }}</span>
                @else
                    <x-icone nome="setas-ordenar" traco="2" class="size-3" />
                @endif
            </a>
        @endif
    </span>
</th>

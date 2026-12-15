{{-- Cabeçalho de coluna que alterna a ordenação da tabela, preservando os filtros da URL. --}}
@props(['coluna', 'rotulo', 'ordenacao'])

@php
    $estaOrdenada = $ordenacao['coluna'] === $coluna;
    $proximaDirecao = $estaOrdenada && $ordenacao['direcao'] === 'asc' ? 'desc' : 'asc';
    $parametros = [...request()->except('page'), 'ordenar' => $coluna, 'direcao' => $proximaDirecao];
@endphp

<th {{ $attributes }} @if ($estaOrdenada) aria-sort="{{ $ordenacao['direcao'] === 'asc' ? 'ascending' : 'descending' }}" @endif>
    <a href="{{ request()->url() }}?{{ http_build_query($parametros) }}"
       @class(['inline-flex items-center gap-1 hover:text-slate-900', 'text-slate-900' => $estaOrdenada])>
        {{ $rotulo }}
        @if ($estaOrdenada)
            <span aria-hidden="true">{{ $ordenacao['direcao'] === 'asc' ? '↑' : '↓' }}</span>
        @endif
    </a>
</th>

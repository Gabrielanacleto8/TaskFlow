{{--
    Cabeçalho de coluna da tabela com ordenação e filtro no estilo do Excel.

    - tipo "lista": caixas de seleção com "Selecionar tudo" e pesquisa (opções em $opcoes: valor => rótulo);
    - tipo "texto": campo "contém" (parâmetro busca);
    - tipo "periodo": intervalo de datas (por padrão data_inicial / data_final; ou chaveInicial / chaveFinal);
    - sem tipo: só ordenação.

    O painel usa a API popover do navegador, que o coloca acima de tudo (não é cortado
    pela rolagem da tabela). O posicionamento e as caixas de seleção ficam em filtros-tabela.js.
--}}
@props([
    'rotulo',
    'coluna',
    'ordenacao',
    'tipo' => null,
    'chave' => null,
    'opcoes' => [],
    'filtros' => [],
    'chaveInicial' => 'data_inicial',
    'chaveFinal' => 'data_final',
])

@php
    $chavesDoFiltro = match ($tipo) {
        'periodo' => [$chaveInicial, $chaveFinal],
        'texto' => ['busca'],
        'lista' => [$chave],
        default => [],
    };

    $estaOrdenada = $ordenacao['coluna'] === $coluna;
    $direcaoAtual = $ordenacao['direcao'];
    $urlComParametros = fn (array $parametros) => request()->url().($parametros === [] ? '' : '?'.http_build_query($parametros));
    $urlDeOrdenacao = fn (string $direcao) => $urlComParametros([...request()->except('page'), 'ordenar' => $coluna, 'direcao' => $direcao]);
    $proximaDirecao = $estaOrdenada && $direcaoAtual === 'asc' ? 'desc' : 'asc';

    $filtroAtivo = collect($chavesDoFiltro)->contains(fn ($chaveDoFiltro) => filled($filtros[$chaveDoFiltro] ?? null));
    $idDoPainel = 'filtro-coluna-'.$coluna;
@endphp

<th {{ $attributes }} @if ($estaOrdenada) aria-sort="{{ $direcaoAtual === 'asc' ? 'ascending' : 'descending' }}" @endif>
    <div class="flex items-center gap-1">
        <a href="{{ $urlDeOrdenacao($proximaDirecao) }}"
           @class(['inline-flex items-center gap-1 hover:text-slate-900', 'text-slate-900' => $estaOrdenada])>
            {{ $rotulo }}
            @if ($estaOrdenada)
                <span aria-hidden="true">{{ $direcaoAtual === 'asc' ? '↑' : '↓' }}</span>
            @endif
        </a>

        @if ($tipo)
            <button type="button" popovertarget="{{ $idDoPainel }}"
                    @class([
                        'grid size-6 cursor-pointer place-items-center rounded-md transition-colors focus-visible:outline-2 focus-visible:outline-slate-700',
                        'bg-slate-800 text-white hover:bg-slate-700' => $filtroAtivo,
                        'text-slate-400 hover:bg-slate-100 hover:text-slate-700' => ! $filtroAtivo,
                    ])
                    title="Filtrar {{ mb_strtolower($rotulo) }}{{ $filtroAtivo ? ' (filtro ativo)' : '' }}"
                    aria-label="Filtrar {{ mb_strtolower($rotulo) }}{{ $filtroAtivo ? ' (filtro ativo)' : '' }}">
                <x-icone nome="filtro" class="size-3.5" />
            </button>
        @endif
    </div>

    @if ($tipo)
        <x-painel-filtro-coluna :rotulo="$rotulo" :coluna="$coluna" :ordenacao="$ordenacao" :tipo="$tipo" :chave="$chave" :opcoes="$opcoes"
                                :filtros="$filtros" :chave-inicial="$chaveInicial" :chave-final="$chaveFinal" />
    @endif
</th>

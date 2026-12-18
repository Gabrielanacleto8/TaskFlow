{{--
    Painel de filtro de uma coluna (popover no estilo do Excel): ordenação, lista / texto / período, OK e Cancelar.
    Abre por qualquer botão com popovertarget="filtro-coluna-{coluna}": o título da coluna (x-filtro-coluna,
    x-demanda.titulo-coluna) ou um chip da barra de filtros. Parâmetros iguais aos de x-filtro-coluna.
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

    $filtroAtivo = collect($chavesDoFiltro)->contains(fn ($chaveDoFiltro) => filled($filtros[$chaveDoFiltro] ?? null));
    $valoresSelecionados = array_map('strval', (array) ($tipo === 'lista' ? ($filtros[$chave] ?? []) : []));
    $idDoPainel = 'filtro-coluna-'.$coluna;

    // Demais parâmetros da URL seguem no formulário, para os filtros das outras colunas continuarem valendo.
    $parametrosPreservados = request()->except([...$chavesDoFiltro, 'page']);
    $camposOcultos = [];
    foreach ($parametrosPreservados as $nome => $valor) {
        foreach ((array) $valor as $item) {
            if (is_scalar($item)) {
                $camposOcultos[] = ['nome' => is_array($valor) ? $nome.'[]' : $nome, 'valor' => (string) $item];
            }
        }
    }
@endphp

@if ($tipo)
    <div popover id="{{ $idDoPainel }}" class="painel-filtro-coluna" data-painel-filtro-coluna>
        <form method="GET" action="{{ request()->url() }}" data-formulario-filtro-coluna>
            @foreach ($camposOcultos as $campo)
                <input type="hidden" name="{{ $campo['nome'] }}" value="{{ $campo['valor'] }}">
            @endforeach

            <p class="mb-1 text-label font-medium text-ink-subtle">{{ $rotulo }}</p>

            <div class="-mx-1 mb-2 border-b border-line pb-2">
                @foreach (['asc' => 'Classificar em ordem crescente', 'desc' => 'Classificar em ordem decrescente'] as $direcao => $texto)
                    <a href="{{ $urlDeOrdenacao($direcao) }}"
                       @class([
                           'flex items-center gap-2 rounded-chip px-1 py-1.5 hover:bg-subtle',
                           'font-medium text-ink' => $estaOrdenada && $direcaoAtual === $direcao,
                           'text-ink-muted' => !($estaOrdenada && $direcaoAtual === $direcao),
                       ])>
                        <span class="w-4 text-center text-ink-subtle" aria-hidden="true">{{ $direcao === 'asc' ? '↑' : '↓' }}</span>{{ $texto }}
                    </a>
                @endforeach
            </div>

            @if ($tipo === 'lista')
                @if (count($opcoes) > 6)
                    <label class="sr-only" for="{{ $idDoPainel }}-pesquisa">Pesquisar em {{ mb_strtolower($rotulo) }}</label>
                    <input id="{{ $idDoPainel }}-pesquisa" type="search" class="campo-formulario mb-2 py-1.5" placeholder="Pesquisar" autocomplete="off" data-pesquisa-filtro>
                @endif

                <div class="max-h-60 overflow-y-auto rounded-botao border border-line p-1">
                    <label class="flex items-center gap-2 rounded-chip px-2 py-1.5 font-medium hover:bg-subtle">
                        <input type="checkbox" class="caixa-selecao" data-selecionar-tudo>
                        (Selecionar tudo)
                    </label>
                    @foreach ($opcoes as $valor => $texto)
                        <label class="flex items-center gap-2 rounded-chip px-2 py-1.5 hover:bg-subtle" data-item-filtro>
                            <input type="checkbox" name="{{ $chave }}[]" value="{{ $valor }}" class="caixa-selecao" data-opcao-filtro
                                   @checked($valoresSelecionados === [] || in_array((string) $valor, $valoresSelecionados, true))>
                            <span data-texto-opcao>{{ $texto }}</span>
                        </label>
                    @endforeach
                    <p class="hidden px-2 py-1.5 text-ink-subtle" data-sem-resultados>Nenhum item encontrado.</p>
                </div>
                <p class="mt-1.5 hidden text-xs text-danger" role="alert" data-aviso-filtro>Selecione ao menos um item.</p>
            @elseif ($tipo === 'texto')
                <label for="{{ $idDoPainel }}-texto" class="rotulo-formulario">Contém</label>
                <input id="{{ $idDoPainel }}-texto" type="search" name="busca" value="{{ $filtros['busca'] ?? '' }}" maxlength="100"
                       class="campo-formulario" placeholder="Título ou descrição" autocomplete="off">
            @elseif ($tipo === 'periodo')
                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label for="{{ $idDoPainel }}-inicio" class="rotulo-formulario">De</label>
                        <input id="{{ $idDoPainel }}-inicio" type="date" name="{{ $chaveInicial }}" value="{{ $filtros[$chaveInicial] ?? '' }}" class="campo-formulario min-w-0">
                    </div>
                    <div>
                        <label for="{{ $idDoPainel }}-fim" class="rotulo-formulario">Até</label>
                        <input id="{{ $idDoPainel }}-fim" type="date" name="{{ $chaveFinal }}" value="{{ $filtros[$chaveFinal] ?? '' }}" class="campo-formulario min-w-0">
                    </div>
                </div>
            @endif

            <div class="mt-3 flex items-center gap-2">
                @if ($filtroAtivo)
                    <a href="{{ $urlComParametros($parametrosPreservados) }}" class="mr-auto text-ink-muted hover:underline">Limpar filtro</a>
                @endif
                <button type="button" class="botao botao-secundario ml-auto py-1.5" popovertarget="{{ $idDoPainel }}" popovertargetaction="hide">Cancelar</button>
                <button type="submit" class="botao botao-primario py-1.5">OK</button>
            </div>
        </form>
    </div>
@endif

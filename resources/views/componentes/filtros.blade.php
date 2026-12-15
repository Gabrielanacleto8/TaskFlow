{{--
    Filtros gerais do Dashboard e do Quadro. Todos funcionam em conjunto.

    Organização:
    - barra: pesquisa, situação (abertas/concluídas), atalho "Atrasadas" e o botão "Filtros";
    - painel "Filtros" (abre e fecha): empresa, responsável, tipo, status, prioridade e período;
    - etiquetas com os filtros ativos, cada uma removível.

    Parâmetros: $filtros (filtros ativos) e $acao (URL do formulário).
    As listas $empresasParaFiltro, $usuariosParaFiltro e $modulosParaFiltro vêm do View Composer (AppServiceProvider).
--}}
@php
    // Filtros em lista podem ter vários valores (escolhidos na tabela). Um select mostra
    // um valor; quando há vários, uma opção extra os mantém juntos, separados por vírgula.
    $valoresDe = fn (string $chave) => array_map('strval', (array) ($filtros[$chave] ?? []));
    $opcaoDeVarios = function (string $chave, string $plural) use ($valoresDe) {
        $valores = $valoresDe($chave);

        return count($valores) > 1 ? ['valor' => implode(',', $valores), 'rotulo' => count($valores).' '.$plural] : null;
    };
    $selecionado = fn (string $chave, $valor) => $valoresDe($chave) === [(string) $valor];

    $situacoesDoPrazo = $valoresDe('situacao_prazo');
    $outrasSituacoesDoPrazo = array_diff($situacoesDoPrazo, ['atrasadas']);

    $listas = [
        'empresa_id' => ['rotulo' => 'Empresa', 'todos' => 'Todas', 'plural' => 'empresas', 'opcoes' => $empresasParaFiltro->pluck('nome', 'id')->all()],
        'responsavel_id' => ['rotulo' => 'Responsável', 'todos' => 'Todos', 'plural' => 'responsáveis', 'opcoes' => $usuariosParaFiltro->pluck('nome', 'id')->all()],
        'tipo' => ['rotulo' => 'Tipo', 'todos' => 'Todos', 'plural' => 'tipos', 'opcoes' => App\Enums\TipoDemanda::opcoes()],
        'status' => ['rotulo' => 'Status', 'todos' => 'Todos', 'plural' => 'status', 'opcoes' => App\Enums\StatusDemanda::opcoes()],
        'prioridade' => ['rotulo' => 'Prioridade', 'todos' => 'Todas', 'plural' => 'prioridades', 'opcoes' => App\Enums\PrioridadeDemanda::opcoes()],
    ];

    // Quantos filtros do painel estão em uso (aparece no botão "Filtros").
    $filtrosDoPainelAtivos = collect([...array_keys($listas), 'data_inicial', 'data_final'])
        ->filter(fn ($chave) => filled($filtros[$chave] ?? null))
        ->count() - (filled($filtros['data_inicial'] ?? null) && filled($filtros['data_final'] ?? null) ? 1 : 0);

    $conclusaoAtual = $filtros['conclusao'] ?? '';
    $opcoesDeConclusao = ['' => 'Todas', 'abertas' => 'Abertas', 'concluidas' => 'Concluídas'];
@endphp

<form method="GET" action="{{ $acao }}" class="space-y-3" role="search">
    {{-- Enter na pesquisa aplica os filtros. --}}
    <button type="submit" class="sr-only" tabindex="-1">Aplicar filtros</button>

    {{-- Módulos escolhidos na tabela seguem valendo (não há campo de módulo aqui). --}}
    @foreach ($valoresDe('modulo') as $modulo)
        <input type="hidden" name="modulo[]" value="{{ $modulo }}">
    @endforeach

    <div class="flex flex-wrap items-center gap-2">
        <div class="relative min-w-0 flex-1 basis-64">
            <label for="filtro-busca" class="sr-only">Pesquisar</label>
            <x-icone nome="pesquisar" class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-slate-400" />
            <input id="filtro-busca" type="search" name="busca" value="{{ $filtros['busca'] ?? '' }}" maxlength="100"
                   placeholder="Pesquisar por título ou descrição" class="campo-formulario pl-9">
        </div>

        <fieldset class="inline-flex rounded-lg border border-slate-300 bg-slate-100 p-0.5">
            <legend class="sr-only">Situação</legend>
            @foreach ($opcoesDeConclusao as $valor => $rotulo)
                <label class="cursor-pointer rounded-md px-3 py-1.5 text-sm text-slate-600 transition-colors hover:text-slate-900 has-checked:bg-white has-checked:font-medium has-checked:text-slate-900 has-checked:shadow-xs has-focus-visible:outline-2 has-focus-visible:outline-slate-700">
                    <input type="radio" name="conclusao" value="{{ $valor }}" class="sr-only" @checked($conclusaoAtual === $valor) data-enviar-ao-alterar>
                    {{ $rotulo }}
                </label>
            @endforeach
        </fieldset>

        <label class="inline-flex cursor-pointer items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3 py-1.75 text-sm text-slate-700 transition-colors hover:bg-slate-50 has-checked:border-red-300 has-checked:bg-red-50 has-checked:text-red-800 has-focus-visible:outline-2 has-focus-visible:outline-slate-700">
            @foreach ($outrasSituacoesDoPrazo as $situacao)
                <input type="hidden" name="situacao_prazo[]" value="{{ $situacao }}">
            @endforeach
            <input type="checkbox" name="situacao_prazo[]" value="atrasadas" class="sr-only" @checked(in_array('atrasadas', $situacoesDoPrazo, true)) data-enviar-ao-alterar>
            <x-icone nome="alerta" class="size-4" />Atrasadas
        </label>

        <button type="button" class="botao botao-secundario" data-alternar-painel-filtros aria-controls="painel-filtros" aria-expanded="false">
            <x-icone nome="filtro" class="size-4" />Filtros
            @if ($filtrosDoPainelAtivos > 0)
                <span class="grid min-w-5 place-items-center rounded-full bg-slate-800 px-1.5 text-xs font-medium text-white tabular-nums">{{ $filtrosDoPainelAtivos }}</span>
            @endif
        </button>
    </div>

    <div id="painel-filtros" hidden class="rounded-xl border border-slate-200 bg-slate-50 p-4">
        <div class="grid gap-x-4 gap-y-3 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($listas as $chave => $lista)
                <div>
                    <label for="filtro-{{ $chave }}" class="rotulo-formulario">{{ $lista['rotulo'] }}</label>
                    <select id="filtro-{{ $chave }}" name="{{ $chave }}" class="campo-formulario bg-white">
                        <option value="">{{ $lista['todos'] }}</option>
                        @if ($varios = $opcaoDeVarios($chave, $lista['plural']))
                            <option value="{{ $varios['valor'] }}" selected>{{ $varios['rotulo'] }}</option>
                        @endif
                        @foreach ($lista['opcoes'] as $valor => $rotulo)
                            <option value="{{ $valor }}" @selected($selecionado($chave, $valor))>{{ $rotulo }}</option>
                        @endforeach
                    </select>
                </div>
            @endforeach

            <fieldset>
                <legend class="rotulo-formulario">Criadas no período</legend>
                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label for="filtro-data-inicial" class="sr-only">De</label>
                        <input id="filtro-data-inicial" type="date" name="data_inicial" value="{{ $filtros['data_inicial'] ?? '' }}" class="campo-formulario min-w-0 bg-white" title="De">
                    </div>
                    <div>
                        <label for="filtro-data-final" class="sr-only">Até</label>
                        <input id="filtro-data-final" type="date" name="data_final" value="{{ $filtros['data_final'] ?? '' }}" class="campo-formulario min-w-0 bg-white" title="Até">
                    </div>
                </div>
            </fieldset>
        </div>

        <div class="mt-4 flex items-center justify-end gap-2 border-t border-slate-200 pt-3">
            <button type="button" class="botao botao-secundario" data-alternar-painel-filtros aria-controls="painel-filtros">Fechar</button>
            <button type="submit" class="botao botao-primario">Aplicar filtros</button>
        </div>
    </div>

    @if ($errors->any())
        <p class="text-sm text-red-700" role="alert">Filtro inválido: {{ $errors->first() }}</p>
    @endif

    @include('componentes.resumo-dos-filtros', ['acao' => $acao])
</form>

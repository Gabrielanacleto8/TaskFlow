{{--
    Filtros ativos em forma de etiquetas, cada uma com o seu "x" para removê-la.
    Parâmetros: $filtros, $acao (URL da página), $mensagemSemFiltros (opcional).
    Usa as listas $empresasParaFiltro, $usuariosParaFiltro e $modulosParaFiltro da página que o inclui.
--}}
@php
    $opcoesPorFiltro = [
        'empresa_id' => ['Empresa', $empresasParaFiltro->pluck('nome', 'id')->all()],
        'responsavel_id' => ['Responsável', $usuariosParaFiltro->pluck('nome', 'id')->all()],
        'tipo' => ['Tipo', App\Enums\TipoDemanda::opcoes()],
        'modulo' => ['Módulo', []],
        'status' => ['Status', App\Enums\StatusDemanda::opcoes()],
        'prioridade' => ['Prioridade', App\Enums\PrioridadeDemanda::opcoes()],
        'situacao_prazo' => ['Prazo', App\Http\Requests\FiltroDemandaRequest::OPCOES_DE_SITUACAO_DO_PRAZO],
        'conclusao' => ['Conclusão', App\Http\Requests\FiltroDemandaRequest::OPCOES_DE_CONCLUSAO],
    ];

    $etiquetas = [];
    if (filled($filtros['busca'] ?? null)) {
        $etiquetas[] = ['texto' => 'Pesquisa: "'.$filtros['busca'].'"', 'remover' => ['busca']];
    }
    foreach ($opcoesPorFiltro as $chave => [$nome, $opcoes]) {
        if (filled($filtros[$chave] ?? null)) {
            $rotulos = array_map(fn ($valor) => $opcoes[$valor] ?? $valor, (array) $filtros[$chave]);
            $etiquetas[] = ['texto' => $nome.': '.implode(', ', $rotulos), 'remover' => [$chave]];
        }
    }
    if (filled($filtros['data_inicial'] ?? null) || filled($filtros['data_final'] ?? null)) {
        $periodo = collect([$filtros['data_inicial'] ?? null, $filtros['data_final'] ?? null])
            ->map(fn ($data) => $data ? Illuminate\Support\Carbon::parse($data)->format('d/m/Y') : '…')->implode(' a ');
        $etiquetas[] = ['texto' => 'Criadas de '.$periodo, 'remover' => ['data_inicial', 'data_final']];
    }
    if (filled($filtros['concluida_de'] ?? null) || filled($filtros['concluida_ate'] ?? null)) {
        $periodo = collect([$filtros['concluida_de'] ?? null, $filtros['concluida_ate'] ?? null])
            ->map(fn ($data) => $data ? Illuminate\Support\Carbon::parse($data)->format('d/m/Y') : '…')->implode(' a ');
        $etiquetas[] = ['texto' => 'Concluídas de '.$periodo, 'remover' => ['concluida_de', 'concluida_ate']];
    }

    $urlSem = function (array $chaves) use ($acao) {
        $parametros = request()->except([...$chaves, 'page']);

        return $acao.($parametros === [] ? '' : '?'.http_build_query($parametros));
    };
    $urlSemFiltros = $acao.(request()->hasAny(['ordenar', 'direcao', 'por_pagina']) ? '?'.http_build_query(request()->only(['ordenar', 'direcao', 'por_pagina'])) : '');
@endphp

@if ($etiquetas !== [] || filled($mensagemSemFiltros ?? null))
    <div class="flex min-h-8 flex-wrap items-center gap-2 text-sm">
        @if ($etiquetas === [])
            <p class="text-slate-500">{{ $mensagemSemFiltros }}</p>
        @else
            @foreach ($etiquetas as $etiqueta)
                <span class="selo max-w-full gap-1 border border-slate-200 bg-white py-0.5 pr-1 text-slate-700">
                    <span class="truncate">{{ $etiqueta['texto'] }}</span>
                    <a href="{{ $urlSem($etiqueta['remover']) }}" class="grid size-5 place-items-center rounded hover:bg-slate-100"
                       aria-label="Remover filtro {{ $etiqueta['texto'] }}" title="Remover filtro">
                        <x-icone nome="fechar" class="size-3" />
                    </a>
                </span>
            @endforeach
            <a href="{{ $urlSemFiltros }}" class="text-slate-600 hover:underline">Limpar todos</a>
        @endif
    </div>
@endif

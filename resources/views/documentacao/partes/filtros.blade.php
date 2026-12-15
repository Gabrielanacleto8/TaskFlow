{{--
    Filtros da documentação: empresa, categoria, tipo, responsável, status e período (data de atualização).
    Parâmetros: $acao, $filtros, $camposPreservados (opcional).
--}}
@php
    $camposPreservados = $camposPreservados ?? [];
    $quantidadeDeFiltros = count(array_intersect_key($filtros, array_flip(['empresa_id', 'categoria_id', 'tipo', 'responsavel_id', 'status', 'data_inicial', 'data_final', 'tag'])));
    $selecionado = fn (string $chave, $valor) => in_array((string) $valor, array_map('strval', (array) ($filtros[$chave] ?? [])), true);
    $grupos = [
        'empresa_id' => ['Empresa', $empresasParaFiltro],
        'categoria_id' => ['Categoria', $categoriasParaFiltro],
        'tipo' => ['Tipo', App\Enums\TipoDocumento::opcoes()],
        'responsavel_id' => ['Responsável', $responsaveisParaFiltro],
        'status' => ['Status', App\Enums\StatusDocumento::opcoes()],
    ];
@endphp

<form method="GET" action="{{ $acao }}" class="mb-4 space-y-3" role="search">
    @foreach ($camposPreservados as $nome => $valor)
        <input type="hidden" name="{{ $nome }}" value="{{ $valor }}">
    @endforeach

    <div class="flex flex-wrap items-center gap-2">
        <label for="busca-documentos" class="sr-only">Pesquisar</label>
        <div class="relative w-full sm:max-w-md">
            <x-icone nome="pesquisar" class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-slate-400" />
            <input id="busca-documentos" type="search" name="busca" value="{{ $filtros['busca'] ?? '' }}" maxlength="100"
                   placeholder="Título, conteúdo, tag, sistema..." class="campo-formulario pl-9">
        </div>
        <button type="submit" class="botao botao-secundario">Buscar</button>
        <button type="button" class="botao botao-secundario" data-alternar-painel-filtros aria-controls="painel-filtros-documentos"
                aria-expanded="{{ $quantidadeDeFiltros > 0 ? 'true' : 'false' }}">
            <x-icone nome="filtro" class="size-4" /> Filtros
            @if ($quantidadeDeFiltros > 0)<span class="selo bg-slate-900 text-white">{{ $quantidadeDeFiltros }}</span>@endif
        </button>
        @if ($filtros !== [])
            <a href="{{ $acao.($camposPreservados ? '?'.http_build_query($camposPreservados) : '') }}" class="text-sm text-slate-600 hover:underline">Limpar filtros</a>
        @endif
    </div>

    <div id="painel-filtros-documentos" class="cartao-painel grid gap-4 p-4 sm:grid-cols-2 lg:grid-cols-3 {{ $quantidadeDeFiltros > 0 ? '' : 'hidden' }}">
        @foreach ($grupos as $chave => [$rotulo, $opcoes])
            <fieldset>
                <legend class="rotulo-formulario">{{ $rotulo }}</legend>
                <div class="max-h-40 space-y-1 overflow-y-auto rounded-lg border border-slate-200 p-2">
                    @forelse ($opcoes as $valor => $nome)
                        <label class="flex items-center gap-2 text-sm">
                            <input type="checkbox" name="{{ $chave }}[]" value="{{ $valor }}" class="caixa-selecao" @checked($selecionado($chave, $valor))>
                            <span class="truncate">{{ $nome }}</span>
                        </label>
                    @empty
                        <p class="text-xs text-slate-500">Nenhuma opção.</p>
                    @endforelse
                </div>
            </fieldset>
        @endforeach
        <fieldset>
            <legend class="rotulo-formulario">Atualizado no período</legend>
            <div class="flex gap-2">
                <label class="sr-only" for="data_inicial">De</label>
                <input id="data_inicial" type="date" name="data_inicial" value="{{ $filtros['data_inicial'] ?? '' }}" class="campo-formulario">
                <label class="sr-only" for="data_final">Até</label>
                <input id="data_final" type="date" name="data_final" value="{{ $filtros['data_final'] ?? '' }}" class="campo-formulario">
            </div>
            @if (! empty($filtros['tag']))
                <input type="hidden" name="tag" value="{{ $filtros['tag'] }}">
                <p class="mt-2 text-xs text-slate-600">Tag: <strong>{{ $filtros['tag'] }}</strong></p>
            @endif
        </fieldset>
        <div class="flex items-end justify-end sm:col-span-2 lg:col-span-3">
            <button type="submit" class="botao botao-primario">Aplicar filtros</button>
        </div>
    </div>
</form>

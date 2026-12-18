{{--
    Barra de pesquisa simples. Parâmetros: $acao, $busca, $placeholder e, opcionalmente,
    $camposPreservados (demais parâmetros da URL, inclusive listas, que seguem na pesquisa).
--}}
@php
    $camposPreservados = $camposPreservados ?? [];
    $urlSemBusca = $acao.($camposPreservados === [] ? '' : '?'.http_build_query($camposPreservados));
@endphp

<form method="GET" action="{{ $acao }}" class="mb-4 flex gap-2" role="search">
    @foreach ($camposPreservados as $nome => $valor)
        @foreach ((array) $valor as $item)
            @if (is_scalar($item))
                <input type="hidden" name="{{ is_array($valor) ? $nome.'[]' : $nome }}" value="{{ $item }}">
            @endif
        @endforeach
    @endforeach

    <label for="busca" class="sr-only">Pesquisar</label>
    <div class="relative w-full sm:max-w-md">
        <x-icone nome="pesquisar" class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-ink-subtle" />
        <input id="busca" type="search" name="busca" value="{{ $busca }}" placeholder="{{ $placeholder }}" maxlength="100" class="campo-formulario pl-9">
    </div>
    <button type="submit" class="botao botao-secundario">Buscar</button>
    @if ($busca !== '')
        <a href="{{ $urlSemBusca }}" class="self-center text-sm whitespace-nowrap text-ink-muted hover:underline">Limpar</a>
    @endif
</form>

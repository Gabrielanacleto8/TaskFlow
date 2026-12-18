{{--
    Moldura de um gráfico: título (o que o gráfico mostra), descrição, legenda, o gráfico
    e a visão em tabela, que dá acesso a todos os valores sem depender de cor nem de mouse.
--}}
@props(['titulo', 'descricao' => null])

<figure {{ $attributes->class('cartao-painel flex min-w-0 flex-col p-4 sm:p-5') }}>
    <figcaption>
        <h2 class="text-sm font-semibold text-ink">{{ $titulo }}</h2>
        @if ($descricao)
            <p class="mt-0.5 text-xs text-ink-subtle">{{ $descricao }}</p>
        @endif
    </figcaption>

    @isset($legenda)
        <div class="mt-3">{{ $legenda }}</div>
    @endisset

    <div class="mt-4 flex-1">{{ $slot }}</div>

    @isset($tabela)
        <details class="group/tabela mt-4 border-t border-line pt-3">
            <summary class="cursor-pointer text-xs text-ink-muted select-none hover:text-ink">
                <span class="group-open/tabela:hidden">Ver em tabela</span>
                <span class="hidden group-open/tabela:inline">Ocultar tabela</span>
            </summary>
            <div class="mt-2 overflow-x-auto">{{ $tabela }}</div>
        </details>
    @endisset
</figure>

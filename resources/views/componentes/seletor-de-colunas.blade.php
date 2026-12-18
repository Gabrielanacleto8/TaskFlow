{{--
    Botão "Colunas": o usuário escolhe quais colunas da tabela quer ver.
    A escolha fica guardada no navegador (localStorage), por tabela.
    Parâmetros: $tabela (identificador, igual ao data-colunas-da-tabela da <table>),
    $colunas (chave => rótulo; as chaves batem com o data-coluna das células).
--}}
<details class="relative" data-seletor-colunas="{{ $tabela }}">
    <summary class="botao botao-secundario list-none [&::-webkit-details-marker]:hidden" title="Escolher colunas visíveis">
        <x-icone nome="colunas" class="size-4" />Colunas
    </summary>
    <div class="absolute right-0 z-30 mt-1 w-56 rounded-xl border border-line bg-surface p-2 text-sm shadow-lg">
        <p class="px-2 pt-1 pb-2 text-xs font-medium text-ink-subtle">Colunas visíveis</p>
        <ul class="space-y-0.5">
            @foreach ($colunas as $chave => $rotulo)
                <li>
                    <label class="flex cursor-pointer items-center gap-2 rounded-md px-2 py-1.5 hover:bg-canvas">
                        <input type="checkbox" class="caixa-selecao" value="{{ $chave }}" data-alternar-coluna checked>
                        {{ $rotulo }}
                    </label>
                </li>
            @endforeach
        </ul>
        <button type="button" class="mt-1 w-full cursor-pointer rounded-md px-2 py-1.5 text-left text-xs text-ink-muted hover:bg-canvas hover:underline" data-restaurar-colunas>
            Mostrar todas
        </button>
    </div>
</details>

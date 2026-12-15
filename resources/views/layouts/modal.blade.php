{{--
    Estrutura do conteúdo carregado dentro da janela modal genérica do layout principal.
    Seções opcionais:
    - cabecalho: substitui o cabeçalho padrão (título + fechar). Deve conter um elemento com id="titulo-modal".
    - classes_do_corpo: espaçamento da área rolável (padrão: px-6 py-5).
    - classes_da_raiz: classes extras da raiz (ex.: modal-demanda, que deixa a janela com 640px).
--}}
<div class="@yield('classes_da_raiz')">
    @hasSection('cabecalho')
        <div class="relative">
            @yield('cabecalho')
            <button type="button" class="ds-botao-icone absolute top-4 right-4" data-fechar-modal aria-label="Fechar">
                <x-icone nome="fechar" traco="2" class="size-4.5" />
            </button>
        </div>
    @else
        <div class="sticky top-0 z-20 flex items-center justify-between gap-3 rounded-t-modal border-b border-line bg-surface px-6 py-4">
            <h2 id="titulo-modal" class="text-base font-semibold tracking-tight">@yield('titulo')</h2>
            <button type="button" class="ds-botao-icone" data-fechar-modal aria-label="Fechar"><x-icone nome="fechar" traco="2" class="size-4.5" /></button>
        </div>
    @endif
    <div class="max-h-[70vh] overflow-y-auto @yield('classes_do_corpo', 'px-6 py-5')">
        @yield('conteudo')
    </div>
    @hasSection('rodape')
        {{-- Rodapé fixo: as ações ficam sempre visíveis. --}}
        <div class="flex flex-wrap items-center gap-2 rounded-b-modal border-t border-line bg-subtle px-6 py-4">
            @yield('rodape')
        </div>
    @endif
</div>

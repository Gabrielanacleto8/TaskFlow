{{-- Busca de documentos para inserir um link interno --}}
<dialog class="m-auto w-[calc(100%-2rem)] max-w-lg rounded-xl border border-slate-200 bg-white p-0 text-slate-900 shadow-xl backdrop:bg-black/50" data-dialogo-link-documento aria-labelledby="titulo-link-documento">
    <div class="flex items-center justify-between border-b border-slate-200 px-5 py-3.5">
        <h2 id="titulo-link-documento" class="text-base font-semibold">Link para outro documento</h2>
        <button type="button" class="botao-icone" data-fechar-dialogo aria-label="Fechar"><x-icone nome="fechar" /></button>
    </div>
    <div class="px-5 py-4">
        <label for="busca-link-documento" class="sr-only">Pesquisar documento</label>
        <input id="busca-link-documento" type="search" class="campo-formulario" placeholder="Digite parte do título" data-busca-link-documento autocomplete="off">
        <ul class="mt-3 max-h-72 divide-y divide-slate-200 overflow-y-auto" data-resultados-link-documento></ul>
    </div>
</dialog>

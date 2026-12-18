@extends('layouts.app')

@section('titulo', $fluxograma->nome)
@section('subtitulo')
    @if ($fluxograma->processo)Processo: <a href="{{ route('documentacao.processos.show', $fluxograma->processo) }}" class="underline">{{ $fluxograma->processo->nome }}</a>@endif
    @if ($fluxograma->documento) · Documento: <a href="{{ route('documentacao.documentos.show', $fluxograma->documento) }}" class="underline">{{ $fluxograma->documento->titulo }}</a>@endif
    @if (! $fluxograma->processo && ! $fluxograma->documento){{ $fluxograma->descricao ?? 'Fluxograma' }}@endif
@endsection

@section('acoes')
    <button type="button" class="botao botao-secundario" data-exportar-fluxograma="png"><x-icone nome="baixar" class="size-4" /> PNG</button>
    <button type="button" class="botao botao-secundario" data-exportar-fluxograma="svg"><x-icone nome="baixar" class="size-4" /> SVG</button>
    @if ($podeEditar)
        <button type="button" class="botao botao-secundario" data-abrir-modal="{{ route('documentacao.fluxogramas.edit', $fluxograma) }}">Propriedades</button>
        <button type="button" class="botao botao-primario" data-salvar-fluxograma>Salvar</button>
    @endif
@endsection

@section('conteudo')
    <div class="grid gap-4 xl:grid-cols-[12rem_minmax(0,1fr)_16rem]"
         data-construtor-fluxograma
         data-somente-leitura="{{ $podeEditar ? 'false' : 'true' }}"
         data-url-salvar="{{ route('documentacao.fluxogramas.diagrama', $fluxograma) }}"
         data-nome-arquivo="{{ Illuminate\Support\Str::slug($fluxograma->nome) ?: 'fluxograma' }}">
        @if ($podeEditar)
            <section class="cartao-painel p-3" aria-labelledby="titulo-elementos">
                <h2 id="titulo-elementos" class="mb-2 text-sm font-semibold">Elementos</h2>
                <p class="mb-2 text-xs text-ink-subtle">Clique para adicionar. Ligue a saída (direita) de um elemento à entrada (esquerda) de outro.</p>
                <div class="grid grid-cols-2 gap-1.5 xl:grid-cols-1">
                    @foreach (['inicio' => 'Início', 'atividade' => 'Atividade', 'decisao' => 'Decisão', 'documento' => 'Documento', 'processo' => 'Processo', 'conector' => 'Conector', 'fim' => 'Fim'] as $tipo => $rotulo)
                        <button type="button" class="botao botao-secundario justify-start px-3 py-1.5 text-xs" data-adicionar-elemento="{{ $tipo }}">
                            <span class="elemento-amostra elemento-amostra-{{ $tipo }}" aria-hidden="true"></span>{{ $rotulo }}
                        </button>
                    @endforeach
                </div>
                <p class="mt-3 text-xs text-ink-subtle" data-indicador-fluxograma role="status" aria-live="polite">Sem alterações</p>
            </section>
        @endif

        <div class="relative min-h-[65vh] overflow-hidden rounded-xl border border-line bg-canvas {{ $podeEditar ? '' : 'xl:col-span-2' }}">
            <div class="absolute inset-0" data-area-fluxograma></div>
            <div class="absolute right-2 bottom-2 flex gap-1">
                <button type="button" class="botao-icone bg-surface" data-zoom="mais" aria-label="Aproximar">+</button>
                <button type="button" class="botao-icone bg-surface" data-zoom="menos" aria-label="Afastar">−</button>
                <button type="button" class="botao-icone bg-surface" data-zoom="reiniciar" aria-label="Tamanho original">1:1</button>
            </div>
        </div>

        <section class="cartao-painel p-3 text-sm" aria-labelledby="titulo-elemento-selecionado">
            <h2 id="titulo-elemento-selecionado" class="mb-2 font-semibold">Elemento selecionado</h2>
            <p class="text-xs text-ink-subtle" data-sem-selecao>{{ $podeEditar ? 'Selecione um elemento para editar o texto e os vínculos.' : 'Selecione um elemento para ver os vínculos.' }}</p>
            <div class="hidden space-y-3" data-painel-elemento>
                <div>
                    <label for="rotulo-elemento" class="rotulo-formulario">Texto</label>
                    <input id="rotulo-elemento" maxlength="200" class="campo-formulario" data-campo-rotulo @disabled(! $podeEditar)>
                </div>
                <div data-grupo-vinculo="documento">
                    <label for="vinculo-documento" class="rotulo-formulario">Documento vinculado</label>
                    <select id="vinculo-documento" class="campo-formulario" data-campo-documento @disabled(! $podeEditar)>
                        <option value="">Nenhum</option>
                        @foreach ($documentosDisponiveis as $opcao)<option value="{{ $opcao['id'] }}">{{ $opcao['nome'] }}</option>@endforeach
                    </select>
                </div>
                <div data-grupo-vinculo="processo">
                    <label for="vinculo-processo" class="rotulo-formulario">Processo vinculado</label>
                    <select id="vinculo-processo" class="campo-formulario" data-campo-processo @disabled(! $podeEditar)>
                        <option value="">Nenhum</option>
                        @foreach ($processosDisponiveis as $opcao)<option value="{{ $opcao['id'] }}">{{ $opcao['nome'] }}</option>@endforeach
                    </select>
                </div>
                <a href="#" class="hidden text-sm underline" data-abrir-vinculo target="_blank" rel="noopener">Abrir o vínculo</a>
                @if ($podeEditar)
                    <button type="button" class="botao botao-perigo w-full" data-remover-elemento>Remover elemento</button>
                @endif
            </div>
            @if ($podeEditar)
                @can('delete', $fluxograma)
                    <button type="button" class="mt-6 text-xs text-danger hover:underline" data-acao-remota data-metodo="DELETE" data-url="{{ route('documentacao.fluxogramas.destroy', $fluxograma) }}"
                            data-confirmacao="Excluir o fluxograma &quot;{{ $fluxograma->nome }}&quot;?">Excluir fluxograma</button>
                @endcan
            @endif
        </section>

        <script type="application/json" data-diagrama-inicial>@json($fluxograma->dados)</script>
        <script type="application/json" data-vinculos-disponiveis>@json(['documento' => $documentosDisponiveis, 'processo' => $processosDisponiveis])</script>
    </div>
@endsection

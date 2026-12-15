@extends('layouts.app')

@section('titulo', 'Editar documento')
@section('subtitulo', 'O rascunho é salvo automaticamente. Os leitores só veem as mudanças depois da publicação.')

@section('acoes')
    <a href="{{ route('documentacao.documentos.show', $documento) }}" class="botao botao-secundario"><x-icone nome="olho" class="size-4" /> Visualizar</a>
    <button type="button" class="botao botao-secundario" data-abrir-modal="{{ route('documentacao.documentos.propriedades', $documento) }}">Propriedades</button>
@endsection

@section('conteudo')

    <div class="grid gap-6 xl:grid-cols-[minmax(0,1fr)_18rem]"
         data-editor-documento
         data-url-salvar="{{ route('documentacao.documentos.rascunho', $documento) }}"
         data-url-anexos="{{ route('documentacao.anexos.store', $documento) }}"
         data-url-busca-documentos="{{ route('documentacao.pesquisa.documentos') }}"
         data-revisao="{{ $documento->revisao_do_rascunho }}"
         data-chave-copia-local="taskflow-documento-{{ $documento->id }}"
         data-intervalo="{{ config('taskflow.documentacao.intervalo_do_salvamento_automatico_ms') }}">
        <div class="min-w-0">
            <label for="titulo-documento" class="sr-only">Título</label>
            <input id="titulo-documento" data-titulo-documento value="{{ $documento->titulo }}" maxlength="200" required
                   class="mb-3 w-full border-0 bg-transparent px-0 text-2xl font-semibold tracking-tight focus:ring-0 focus:outline-none" placeholder="Título do documento">

            @include('documentacao.partes.barra-do-editor', ['comImagem' => true])

            <div class="conteudo-documento editor-documento min-h-[60vh] rounded-xl border border-slate-200 bg-white px-6 py-5" data-area-editor></div>
            <script type="application/json" data-conteudo-inicial>@json($documento->conteudo)</script>
            <template data-html-inicial>{!! $documento->conteudo_html !!}</template>
            <input type="file" accept="image/png,image/jpeg,image/gif,image/webp" hidden data-seletor-imagem>
        </div>

        <aside class="space-y-4">
            <section class="cartao-painel p-4 text-sm">
                <p class="mb-1 flex items-center justify-between"><span class="text-slate-500">Status</span><span data-status-documento><x-documentacao.selo-status :status="$documento->status" /></span></p>
                @if ($documento->foiPublicado())
                    <p class="mt-2 text-xs text-slate-500">A versão publicada continua visível aos leitores até que uma nova versão seja aprovada.</p>
                @endif
                <a href="{{ route('documentacao.documentos.show', $documento) }}" class="botao botao-secundario mt-3 w-full">Concluir e enviar para aprovação</a>
            </section>

            <section class="cartao-painel p-4 text-sm" aria-labelledby="titulo-anexos-editor">
                <h2 id="titulo-anexos-editor" class="mb-2 font-semibold">Anexos</h2>
                <ul class="mb-3 space-y-1.5" data-lista-anexos>
                    @foreach ($documento->anexos as $anexo)
                        <li class="flex items-center gap-2">
                            <a href="{{ route('documentacao.anexos.show', [$documento, $anexo]) }}" target="_blank" rel="noopener" class="min-w-0 flex-1 truncate hover:underline">{{ $anexo->nome_original }}</a>
                            <span class="text-xs text-slate-500">{{ $anexo->tamanhoLegivel() }}</span>
                            <button type="button" class="botao-icone hover:text-red-700" title="Excluir anexo" aria-label="Excluir anexo {{ $anexo->nome_original }}"
                                    data-acao-remota data-metodo="DELETE" data-url="{{ route('documentacao.anexos.destroy', [$documento, $anexo]) }}"
                                    data-confirmacao="Excluir o anexo &quot;{{ $anexo->nome_original }}&quot;? Se for uma imagem usada no texto, ela deixará de aparecer.">
                                <x-icone nome="lixeira" class="size-3.5" />
                            </button>
                        </li>
                    @endforeach
                </ul>
                <label class="botao botao-secundario w-full cursor-pointer">
                    <x-icone nome="anexo" class="size-4" /> Enviar arquivos
                    <input type="file" multiple hidden data-enviar-anexos accept=".{{ implode(',.', config('taskflow.documentacao.anexos.extensoes_permitidas')) }}">
                </label>
                <p class="mt-2 text-xs text-slate-500">Até {{ (int) (config('taskflow.documentacao.anexos.tamanho_maximo_kb') / 1024) }} MB por arquivo. Formatos: {{ implode(', ', config('taskflow.documentacao.anexos.extensoes_permitidas')) }}.</p>
            </section>
        </aside>
    </div>

    @include('documentacao.partes.dialogo-link-documento')
@endsection

@extends('layouts.app')

@section('titulo', $modelo->exists ? 'Editar modelo' : 'Novo modelo')

@section('acoes')
    <a href="{{ route('documentacao.modelos.index') }}" class="botao botao-secundario"><x-icone nome="seta-esquerda" class="size-4" /> Voltar</a>
@endsection

@section('conteudo')
    <form method="POST" action="{{ $modelo->exists ? route('documentacao.modelos.update', $modelo) : route('documentacao.modelos.store') }}"
          data-formulario-assincrono class="space-y-4">
        @csrf
        @if ($modelo->exists) @method('PUT') @endif
        <input type="hidden" name="conteudo">
        <input type="hidden" name="conteudo_html">

        <div class="grid gap-4 md:grid-cols-3">
            <div>
                <label for="nome" class="rotulo-formulario">Nome *</label>
                <input id="nome" name="nome" value="{{ $modelo->nome }}" required maxlength="100" class="campo-formulario" autofocus>
                <x-erro-campo campo="nome" />
            </div>
            <div>
                <label for="tipo" class="rotulo-formulario">Tipo de documento *</label>
                <select id="tipo" name="tipo" required class="campo-formulario">
                    @foreach (App\Enums\TipoDocumento::opcoes() as $valor => $rotulo)
                        <option value="{{ $valor }}" @selected($modelo->tipo?->value === $valor)>{{ $rotulo }}</option>
                    @endforeach
                </select>
                <x-erro-campo campo="tipo" />
            </div>
            <div>
                <label for="descricao" class="rotulo-formulario">Descrição</label>
                <input id="descricao" name="descricao" value="{{ $modelo->descricao }}" maxlength="255" class="campo-formulario">
                <x-erro-campo campo="descricao" />
            </div>
        </div>
        <label class="flex items-center gap-2 text-sm">
            <input type="checkbox" name="ativo" value="1" @checked($modelo->ativo) class="caixa-selecao"> Modelo ativo (aparece ao criar documentos)
        </label>

        <div data-editor-documento data-modo="modelo" data-url-busca-documentos="{{ route('documentacao.pesquisa.documentos') }}">
            <span class="rotulo-formulario">Conteúdo</span>
            @include('documentacao.partes.barra-do-editor', ['comImagem' => false])
            <div class="conteudo-documento editor-documento min-h-[50vh] rounded-xl border border-slate-200 bg-white px-6 py-5" data-area-editor></div>
            <script type="application/json" data-conteudo-inicial>@json($modelo->conteudo)</script>
            <template data-html-inicial>{!! $modelo->conteudo_html !!}</template>
            <x-erro-campo campo="conteudo_html" />
        </div>

        <div class="flex justify-end gap-2 border-t border-slate-200 pt-4">
            <a href="{{ route('documentacao.modelos.index') }}" class="botao botao-secundario">Cancelar</a>
            <button type="submit" class="botao botao-primario">Salvar modelo</button>
        </div>
    </form>

    @include('documentacao.partes.dialogo-link-documento')
@endsection

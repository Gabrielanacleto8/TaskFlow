@extends(request()->ajax() ? 'layouts.modal' : 'layouts.app')

@section('titulo', $categoria->exists ? 'Editar categoria' : 'Nova categoria')

@section('conteudo')
    <form method="POST" action="{{ $categoria->exists ? route('documentacao.categorias.update', $categoria) : route('documentacao.categorias.store') }}"
          data-formulario-assincrono class="space-y-4">
        @csrf
        @if ($categoria->exists) @method('PUT') @endif

        <div>
            <label for="nome" class="rotulo-formulario">Nome *</label>
            <input id="nome" name="nome" value="{{ old('nome', $categoria->nome) }}" required maxlength="100" class="campo-formulario" autofocus>
            <x-erro-campo campo="nome" />
        </div>
        <div>
            <label for="descricao" class="rotulo-formulario">Descrição</label>
            <input id="descricao" name="descricao" value="{{ old('descricao', $categoria->descricao) }}" maxlength="255" class="campo-formulario">
            <x-erro-campo campo="descricao" />
        </div>
        <label class="flex items-center gap-2 text-sm">
            <input type="checkbox" name="ativo" value="1" @checked(old('ativo', $categoria->ativo)) class="caixa-selecao">
            Categoria ativa (disponível para novos documentos)
        </label>

        <div class="flex justify-end gap-2 border-t border-slate-200 pt-4">
            <button type="button" class="botao botao-secundario" data-fechar-modal>Cancelar</button>
            <button type="submit" class="botao botao-primario">Salvar</button>
        </div>
    </form>
@endsection

@extends(request()->ajax() ? 'layouts.modal' : 'layouts.app')

@section('titulo', $empresa->exists ? 'Editar empresa' : 'Nova empresa')

@section('conteudo')
    <form method="POST" action="{{ $empresa->exists ? route('empresas.update', $empresa) : route('empresas.store') }}"
          data-formulario-assincrono class="space-y-4">
        @csrf
        @if ($empresa->exists) @method('PUT') @endif

        <div>
            <label for="nome" class="rotulo-formulario">Nome *</label>
            <input id="nome" name="nome" value="{{ old('nome', $empresa->nome) }}" required maxlength="150" class="campo-formulario" autofocus>
            <x-erro-campo campo="nome" />
        </div>

        <label class="flex items-center gap-2 text-sm">
            <input type="checkbox" name="ativo" value="1" @checked(old('ativo', $empresa->ativo)) class="caixa-selecao">
            Empresa ativa (disponível para novas demandas)
        </label>
        <x-erro-campo campo="ativo" />

        <div class="flex justify-end gap-2 border-t border-slate-200 pt-4">
            <button type="button" class="botao botao-secundario" data-fechar-modal>Cancelar</button>
            <button type="submit" class="botao botao-primario">Salvar</button>
        </div>
    </form>
@endsection

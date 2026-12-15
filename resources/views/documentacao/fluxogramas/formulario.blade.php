@extends(request()->ajax() ? 'layouts.modal' : 'layouts.app')

@section('titulo', $fluxograma->exists ? 'Propriedades do fluxograma' : 'Novo fluxograma')

@section('conteudo')
    <form method="POST" data-formulario-assincrono class="space-y-4"
          action="{{ $fluxograma->exists ? route('documentacao.fluxogramas.update', $fluxograma) : route('documentacao.fluxogramas.store') }}">
        @csrf
        @if ($fluxograma->exists) @method('PUT') @endif
        <div>
            <label for="nome" class="rotulo-formulario">Nome *</label>
            <input id="nome" name="nome" value="{{ $fluxograma->nome }}" required maxlength="200" class="campo-formulario" autofocus>
            <x-erro-campo campo="nome" />
        </div>
        <div>
            <label for="descricao" class="rotulo-formulario">Descrição</label>
            <textarea id="descricao" name="descricao" rows="2" maxlength="1000" class="campo-formulario">{{ $fluxograma->descricao }}</textarea>
            <x-erro-campo campo="descricao" />
        </div>
        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="processo_id" class="rotulo-formulario">Processo</label>
                <select id="processo_id" name="processo_id" class="campo-formulario">
                    <option value="">Nenhum</option>
                    @foreach ($processos as $processo)
                        <option value="{{ $processo->id }}" @selected($fluxograma->processo_id === $processo->id)>{{ $processo->nome }}</option>
                    @endforeach
                </select>
                <x-erro-campo campo="processo_id" />
            </div>
            <div>
                <label for="documento_id" class="rotulo-formulario">Documento</label>
                <select id="documento_id" name="documento_id" class="campo-formulario">
                    <option value="">Nenhum</option>
                    @foreach ($documentos as $documento)
                        <option value="{{ $documento->id }}" @selected($fluxograma->documento_id === $documento->id)>{{ $documento->titulo }}</option>
                    @endforeach
                </select>
                <x-erro-campo campo="documento_id" />
            </div>
        </div>
        <div class="flex justify-end gap-2 border-t border-slate-200 pt-4">
            <button type="button" class="botao botao-secundario" data-fechar-modal>Cancelar</button>
            <button type="submit" class="botao botao-primario">{{ $fluxograma->exists ? 'Salvar' : 'Criar e abrir o construtor' }}</button>
        </div>
    </form>
@endsection

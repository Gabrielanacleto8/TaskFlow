@extends(request()->ajax() ? 'layouts.modal' : 'layouts.app')

@section('titulo', $etapa->exists ? 'Editar etapa '.$etapa->ordem : 'Nova etapa')

@section('conteudo')
    <form method="POST" data-formulario-assincrono class="space-y-4"
          action="{{ $etapa->exists ? route('documentacao.processos.etapas.update', [$processo, $etapa]) : route('documentacao.processos.etapas.store', $processo) }}">
        @csrf
        @if ($etapa->exists) @method('PUT') @endif
        <div>
            <label for="titulo" class="rotulo-formulario">Título *</label>
            <input id="titulo" name="titulo" value="{{ $etapa->titulo }}" required maxlength="200" class="campo-formulario" autofocus>
            <x-erro-campo campo="titulo" />
        </div>
        <div>
            <label for="descricao" class="rotulo-formulario">Descrição</label>
            <textarea id="descricao" name="descricao" rows="3" maxlength="5000" class="campo-formulario">{{ $etapa->descricao }}</textarea>
            <x-erro-campo campo="descricao" />
        </div>
        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="responsavel_id" class="rotulo-formulario">Responsável</label>
                <select id="responsavel_id" name="responsavel_id" class="campo-formulario">
                    <option value="">Sem responsável</option>
                    @foreach ($usuarios as $usuario)
                        <option value="{{ $usuario->id }}" @selected($etapa->responsavel_id === $usuario->id)>{{ $usuario->nome }}</option>
                    @endforeach
                </select>
                <x-erro-campo campo="responsavel_id" />
            </div>
            <div>
                <label for="prazo_em_dias" class="rotulo-formulario">Prazo (dias)</label>
                <input id="prazo_em_dias" name="prazo_em_dias" type="number" min="0" max="3650" value="{{ $etapa->prazo_em_dias }}" class="campo-formulario">
                <x-erro-campo campo="prazo_em_dias" />
            </div>
        </div>
        <div>
            <label for="observacoes" class="rotulo-formulario">Observações</label>
            <textarea id="observacoes" name="observacoes" rows="2" maxlength="5000" class="campo-formulario">{{ $etapa->observacoes }}</textarea>
            <x-erro-campo campo="observacoes" />
        </div>
        @include('documentacao.partes.seletor-documentos', ['nome' => 'documentos', 'selecionados' => $etapa->exists ? $etapa->documentos->pluck('id')->all() : []])

        <div class="flex justify-end gap-2 border-t border-slate-200 pt-4">
            <button type="button" class="botao botao-secundario" data-fechar-modal>Cancelar</button>
            <button type="submit" class="botao botao-primario">Salvar</button>
        </div>
    </form>
@endsection

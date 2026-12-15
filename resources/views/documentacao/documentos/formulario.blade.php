@extends(request()->ajax() ? 'layouts.modal' : 'layouts.app')

@section('titulo', $documento->exists ? 'Propriedades do documento' : 'Novo documento')

@php
    $visibilidadeAtual = old('visibilidade', $documento->visibilidade?->value ?? 'todos');
    $compartilhados = old('usuarios_compartilhados', $documento->exists ? $documento->usuariosCompartilhados->pluck('id')->all() : []);
    $tagsAtuais = old('tags', $documento->exists ? $documento->tags->pluck('nome')->implode(', ') : '');
@endphp

@section('conteudo')
    <form method="POST" id="formulario-documento" data-formulario-assincrono class="space-y-4"
          action="{{ $documento->exists ? route('documentacao.documentos.update', $documento) : route('documentacao.documentos.store') }}">
        @csrf
        @if ($documento->exists) @method('PUT') @endif
        @if ($demanda)
            <input type="hidden" name="demanda_id" value="{{ $demanda->id }}">
            <p class="rounded-lg bg-sky-50 px-3 py-2 text-sm text-sky-800">O documento ficará vinculado à demanda #{{ $demanda->id }} — {{ $demanda->titulo }}.</p>
        @endif

        @if (! $documento->exists && $modelos->isNotEmpty())
            <div>
                <label for="modelo_id" class="rotulo-formulario">Começar a partir de um modelo</label>
                <select id="modelo_id" name="modelo_id" class="campo-formulario">
                    <option value="">Documento em branco</option>
                    @foreach ($modelos as $modelo)
                        <option value="{{ $modelo->id }}" @selected((int) old('modelo_id', $modeloSelecionado) === $modelo->id)>{{ $modelo->nome }}</option>
                    @endforeach
                </select>
                <x-erro-campo campo="modelo_id" />
            </div>
        @endif

        <div>
            <label for="titulo" class="rotulo-formulario">Título *</label>
            <input id="titulo" name="titulo" value="{{ old('titulo', $documento->titulo) }}" required maxlength="200" class="campo-formulario" autofocus>
            <x-erro-campo campo="titulo" />
        </div>

        <div>
            <label for="resumo" class="rotulo-formulario">Resumo</label>
            <textarea id="resumo" name="resumo" rows="2" maxlength="500" class="campo-formulario">{{ old('resumo', $documento->resumo) }}</textarea>
            <x-erro-campo campo="resumo" />
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="tipo" class="rotulo-formulario">Tipo *</label>
                <select id="tipo" name="tipo" required class="campo-formulario">
                    <option value="">Selecione</option>
                    @foreach (App\Enums\TipoDocumento::opcoes() as $valor => $rotulo)
                        <option value="{{ $valor }}" @selected(old('tipo', $documento->tipo?->value ?? $documento->getAttributes()['tipo'] ?? null) === $valor)>{{ $rotulo }}</option>
                    @endforeach
                </select>
                <x-erro-campo campo="tipo" />
            </div>
            <div>
                <label for="categoria_id" class="rotulo-formulario">Categoria</label>
                <select id="categoria_id" name="categoria_id" class="campo-formulario">
                    <option value="">Sem categoria</option>
                    @foreach ($categorias as $categoria)
                        <option value="{{ $categoria->id }}" @selected((int) old('categoria_id', $documento->categoria_id) === $categoria->id)>{{ $categoria->nome }}</option>
                    @endforeach
                </select>
                <x-erro-campo campo="categoria_id" />
            </div>
            <div>
                <label for="responsavel_id" class="rotulo-formulario">Responsável pela manutenção</label>
                @php
                    $podeAlterarResponsavel = ! $documento->exists
                        || App\Http\Requests\Documentacao\DocumentoRequest::podeAlterarResponsavel(auth()->user(), $documento);
                @endphp
                <select id="responsavel_id" name="responsavel_id" class="campo-formulario" @disabled(! $podeAlterarResponsavel)
                        @unless ($podeAlterarResponsavel) title="Somente o autor ou quem aprova documentos pode trocar o responsável." @endunless>
                    <option value="">Sem responsável</option>
                    @foreach ($usuarios as $usuario)
                        <option value="{{ $usuario->id }}" @selected((int) old('responsavel_id', $documento->responsavel_id) === $usuario->id)>{{ $usuario->nome }}</option>
                    @endforeach
                </select>
                <x-erro-campo campo="responsavel_id" />
            </div>
            <div>
                <label for="empresa_id" class="rotulo-formulario">Empresa</label>
                <select id="empresa_id" name="empresa_id" class="campo-formulario">
                    <option value="">Nenhuma (documento geral)</option>
                    @foreach ($empresas as $empresa)
                        <option value="{{ $empresa->id }}" @selected((int) old('empresa_id', $documento->empresa_id) === $empresa->id)>{{ $empresa->nome }}</option>
                    @endforeach
                </select>
                <x-erro-campo campo="empresa_id" />
            </div>
        </div>

        <fieldset>
            <legend class="rotulo-formulario">Visibilidade *</legend>
            <div class="grid gap-2 sm:grid-cols-2">
                @foreach (App\Enums\VisibilidadeDocumento::cases() as $opcao)
                    <label class="flex cursor-pointer gap-2 rounded-lg border border-slate-200 p-2.5 text-sm has-checked:border-slate-900 has-checked:bg-slate-50">
                        <input type="radio" name="visibilidade" value="{{ $opcao->value }}" class="mt-0.5" @checked($visibilidadeAtual === $opcao->value)>
                        <span>
                            <span class="flex items-center gap-1.5 font-medium"><x-icone :nome="$opcao->icone()" class="size-4" />{{ $opcao->rotulo() }}</span>
                            <span class="block text-xs text-slate-500">{{ $opcao->descricao() }}</span>
                        </span>
                    </label>
                @endforeach
            </div>
            <x-erro-campo campo="visibilidade" />
        </fieldset>

        <details class="rounded-lg border border-slate-200" @if ($visibilidadeAtual === 'usuarios' || $errors->has('usuarios_compartilhados')) open @endif>
            <summary class="cursor-pointer px-3 py-2 text-sm font-medium">Usuários com acesso (visibilidade "Usuários específicos")</summary>
            <div class="max-h-48 space-y-1 overflow-y-auto border-t border-slate-200 p-3">
                @foreach ($usuarios as $usuario)
                    <label class="flex items-center gap-2 text-sm">
                        <input type="checkbox" name="usuarios_compartilhados[]" value="{{ $usuario->id }}" class="caixa-selecao"
                               @checked(in_array($usuario->id, array_map('intval', (array) $compartilhados), true))>
                        {{ $usuario->nome }}
                    </label>
                @endforeach
            </div>
            <div class="px-3 pb-2"><x-erro-campo campo="usuarios_compartilhados" /></div>
        </details>

        <div>
            <label for="tags" class="rotulo-formulario">Tags</label>
            <input id="tags" name="tags" value="{{ is_array($tagsAtuais) ? implode(', ', $tagsAtuais) : $tagsAtuais }}" maxlength="600" class="campo-formulario" placeholder="Separe por vírgulas: api, faturamento, nfe">
            <x-erro-campo campo="tags" />
        </div>

        <div class="grid gap-4 sm:grid-cols-3">
            <div>
                <label for="sistema" class="rotulo-formulario">Sistema</label>
                <input id="sistema" name="sistema" value="{{ old('sistema', $documento->sistema) }}" maxlength="100" class="campo-formulario" list="sistemas-sugeridos">
                <datalist id="sistemas-sugeridos">
                    @foreach ($sistemasSugeridos as $sistema)<option value="{{ $sistema }}"></option>@endforeach
                </datalist>
                <x-erro-campo campo="sistema" />
            </div>
            <div>
                <label for="projeto" class="rotulo-formulario">Projeto</label>
                <input id="projeto" name="projeto" value="{{ old('projeto', $documento->projeto) }}" maxlength="100" class="campo-formulario">
                <x-erro-campo campo="projeto" />
            </div>
            <div>
                <label for="modulo" class="rotulo-formulario">Módulo</label>
                <input id="modulo" name="modulo" value="{{ old('modulo', $documento->modulo) }}" maxlength="100" class="campo-formulario">
                <x-erro-campo campo="modulo" />
            </div>
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="frequencia_revisao_em_dias" class="rotulo-formulario">Revisão periódica</label>
                <select id="frequencia_revisao_em_dias" name="frequencia_revisao_em_dias" class="campo-formulario">
                    <option value="">Sem revisão periódica</option>
                    @foreach (config('taskflow.documentacao.revisao.frequencias') as $dias => $rotulo)
                        <option value="{{ $dias }}" @selected((int) old('frequencia_revisao_em_dias', $documento->frequencia_revisao_em_dias) === $dias)>{{ $rotulo }} ({{ $dias }} dias)</option>
                    @endforeach
                </select>
                <x-erro-campo campo="frequencia_revisao_em_dias" />
            </div>
            @if ($documento->exists)
                <div>
                    <label for="proxima_revisao_em" class="rotulo-formulario">Próxima revisão</label>
                    <input id="proxima_revisao_em" type="date" name="proxima_revisao_em" value="{{ old('proxima_revisao_em', $documento->proxima_revisao_em?->format('Y-m-d')) }}" class="campo-formulario">
                    <x-erro-campo campo="proxima_revisao_em" />
                </div>
            @endif
        </div>
    </form>
@endsection

@section('rodape')
    <div class="ml-auto flex gap-2">
        <button type="button" class="botao botao-secundario" data-fechar-modal>Cancelar</button>
        <button type="submit" form="formulario-documento" class="botao botao-primario">{{ $documento->exists ? 'Salvar' : 'Criar e abrir o editor' }}</button>
    </div>
@endsection

@extends(request()->ajax() ? 'layouts.modal' : 'layouts.app')

@section('titulo', $demanda->exists ? 'Editar demanda #'.$demanda->id : 'Nova demanda')

@section('conteudo')
    <form method="POST" action="{{ $demanda->exists ? route('demandas.update', $demanda) : route('demandas.store') }}"
          data-formulario-assincrono enctype="multipart/form-data" class="grid gap-4 sm:grid-cols-2">
        @csrf
        @if ($demanda->exists) @method('PUT') @endif

        {{-- Tipo: a primeira escolha ao abrir uma demanda. Sem opção pré-marcada no cadastro. --}}
        <fieldset class="sm:col-span-2">
            <legend class="rotulo-formulario">Tipo *</legend>
            <div class="grid gap-2 sm:grid-cols-2">
                @foreach (App\Enums\TipoDemanda::cases() as $tipo)
                    <label class="flex cursor-pointer gap-2.5 rounded-lg border border-slate-300 bg-white p-3 transition-colors hover:bg-slate-50 has-checked:border-slate-800 has-checked:bg-slate-50 has-checked:ring-1 has-checked:ring-slate-800 has-focus-visible:outline-2 has-focus-visible:outline-offset-2 has-focus-visible:outline-slate-700">
                        <input type="radio" name="tipo" value="{{ $tipo->value }}" class="sr-only" required
                               @checked(old('tipo', $demanda->tipo?->value) === $tipo->value)>
                        <x-icone :nome="$tipo->icone()" class="mt-0.5 size-4 text-slate-700" />
                        <span>
                            <span class="block text-sm font-medium text-slate-900">{{ $tipo->rotulo() }}</span>
                            <span class="block text-xs text-slate-500">{{ $tipo->descricao() }}</span>
                        </span>
                    </label>
                @endforeach
            </div>
            <x-erro-campo campo="tipo" />
        </fieldset>

        <div class="sm:col-span-2">
            <label for="titulo" class="rotulo-formulario">Título *</label>
            <input id="titulo" name="titulo" value="{{ old('titulo', $demanda->titulo) }}" required maxlength="200" class="campo-formulario" autofocus>
            <x-erro-campo campo="titulo" />
        </div>

        <div class="sm:col-span-2">
            <label for="descricao" class="rotulo-formulario">Descrição</label>
            <textarea id="descricao" name="descricao" rows="4" maxlength="10000" class="campo-formulario">{{ old('descricao', $demanda->descricao) }}</textarea>
            <x-erro-campo campo="descricao" />
        </div>

        <div>
            <label for="empresa_id" class="rotulo-formulario">Empresa *</label>
            <select id="empresa_id" name="empresa_id" required class="campo-formulario">
                <option value="">Selecione</option>
                @foreach ($empresas as $empresa)
                    <option value="{{ $empresa->id }}" @selected(old('empresa_id', $demanda->empresa_id) == $empresa->id)>
                        {{ $empresa->nome }}@unless ($empresa->ativo) (inativa)@endunless
                    </option>
                @endforeach
            </select>
            <x-erro-campo campo="empresa_id" />
        </div>

        <div>
            <label for="modulo" class="rotulo-formulario">Módulo *</label>
            <input id="modulo" name="modulo" value="{{ old('modulo', $demanda->modulo) }}" required maxlength="100" class="campo-formulario"
                   list="modulos-sugeridos" autocomplete="off" placeholder="Ex.: Financeiro, Estoque, Fiscal">
            <datalist id="modulos-sugeridos">
                @foreach ($modulosSugeridos as $moduloSugerido)
                    <option value="{{ $moduloSugerido }}"></option>
                @endforeach
            </datalist>
            <x-erro-campo campo="modulo" />
        </div>

        <div>
            <label for="solicitante" class="rotulo-formulario">Solicitante</label>
            <input id="solicitante" name="solicitante" value="{{ old('solicitante', $demanda->solicitante) }}" maxlength="120" class="campo-formulario"
                   list="solicitantes-sugeridos" autocomplete="off" placeholder="Nome de quem pediu a demanda">
            <datalist id="solicitantes-sugeridos">
                @foreach ($solicitantesSugeridos as $solicitanteSugerido)
                    <option value="{{ $solicitanteSugerido }}"></option>
                @endforeach
            </datalist>
            <x-erro-campo campo="solicitante" />
        </div>

        <div>
            <label for="responsavel_id" class="rotulo-formulario">Responsável *</label>
            <select id="responsavel_id" name="responsavel_id" required class="campo-formulario">
                <option value="">Selecione</option>
                @foreach ($usuarios as $usuario)
                    <option value="{{ $usuario->id }}" @selected(old('responsavel_id', $demanda->responsavel_id ?? ($demanda->exists ? null : auth()->id())) == $usuario->id)>
                        {{ $usuario->nome }}@unless ($usuario->ativo) (inativo)@endunless
                    </option>
                @endforeach
            </select>
            <x-erro-campo campo="responsavel_id" />
        </div>

        <div>
            <label for="status" class="rotulo-formulario">Status *</label>
            <select id="status" name="status" required class="campo-formulario">
                @foreach (App\Enums\StatusDemanda::opcoes() as $valor => $rotulo)
                    <option value="{{ $valor }}" @selected(old('status', $demanda->status?->value ?? 'a_fazer') === $valor)>{{ $rotulo }}</option>
                @endforeach
            </select>
            <x-erro-campo campo="status" />
        </div>

        <div>
            <label for="prioridade" class="rotulo-formulario">Prioridade *</label>
            <select id="prioridade" name="prioridade" required class="campo-formulario">
                @foreach (App\Enums\PrioridadeDemanda::opcoes() as $valor => $rotulo)
                    <option value="{{ $valor }}" @selected(old('prioridade', $demanda->prioridade?->value) === $valor)>{{ $rotulo }}</option>
                @endforeach
            </select>
            <x-erro-campo campo="prioridade" />
        </div>

        <div>
            <label for="prazo" class="rotulo-formulario">Prazo de conclusão</label>
            <input id="prazo" name="prazo" type="date" value="{{ old('prazo', $demanda->prazo?->format('Y-m-d')) }}" class="campo-formulario">
            <x-erro-campo campo="prazo" />
        </div>

        <div class="sm:col-span-2">
            <label for="imagens" class="rotulo-formulario">Imagens</label>
            <label for="imagens" data-area-imagens
                   class="flex cursor-pointer flex-col items-center justify-center gap-1 rounded-lg border border-dashed border-slate-300 bg-slate-50 px-4 py-5 text-center text-sm text-slate-600 transition-colors hover:bg-slate-100 data-[arrastando=true]:border-slate-600 data-[arrastando=true]:bg-slate-100">
                <x-icone nome="imagem" class="size-6 text-slate-400" />
                <span><span class="font-medium text-slate-900">Selecione</span>, arraste ou cole (Ctrl+V) imagens aqui</span>
                <span class="text-xs text-slate-500">
                    {{ strtoupper(implode(', ', config('taskflow.imagens.extensoes_permitidas'))) }} · até {{ (int) (config('taskflow.imagens.tamanho_maximo_kb') / 1024) }} MB cada · até {{ config('taskflow.imagens.limite_por_envio') }} por envio
                </span>
            </label>
            <input id="imagens" name="imagens[]" type="file" multiple class="sr-only" data-entrada-imagens
                   accept="{{ collect(config('taskflow.imagens.extensoes_permitidas'))->map(fn ($extensao) => '.'.$extensao)->implode(',') }}">
            <ul class="mt-2 grid grid-cols-4 gap-2 empty:hidden sm:grid-cols-6" data-previa-imagens aria-label="Imagens selecionadas"></ul>
            @if ($demanda->exists && $demanda->imagens()->exists())
                <p class="mt-1 text-xs text-slate-500">As imagens já enviadas ficam nos detalhes da demanda, onde também podem ser excluídas.</p>
            @endif
            <x-erro-campo campo="imagens" />
        </div>

        @if ($empresas->isEmpty() || $usuarios->isEmpty())
            <p class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900 sm:col-span-2">
                É necessário ter ao menos uma empresa e um usuário ativos para cadastrar demandas.
            </p>
        @endif

        <div class="flex justify-end gap-2 border-t border-slate-200 pt-4 sm:col-span-2">
            <button type="button" class="botao botao-secundario" data-fechar-modal>Cancelar</button>
            <button type="submit" class="botao botao-primario">{{ $demanda->exists ? 'Salvar alterações' : 'Criar demanda' }}</button>
        </div>
    </form>
@endsection

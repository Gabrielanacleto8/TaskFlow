@extends(request()->ajax() ? 'layouts.modal' : 'layouts.app')

@section('titulo', $usuario->exists ? 'Editar usuário' : 'Novo usuário')

@section('conteudo')
    <form method="POST" action="{{ $usuario->exists ? route('usuarios.update', $usuario) : route('usuarios.store') }}"
          data-formulario-assincrono class="grid gap-4 sm:grid-cols-2">
        @csrf
        @if ($usuario->exists) @method('PUT') @endif

        <div>
            <label for="nome" class="rotulo-formulario">Nome *</label>
            <input id="nome" name="nome" value="{{ old('nome', $usuario->nome) }}" required maxlength="150" class="campo-formulario" autofocus>
            <x-erro-campo campo="nome" />
        </div>

        <div>
            <label for="email" class="rotulo-formulario">E-mail *</label>
            <input id="email" name="email" type="email" value="{{ old('email', $usuario->email) }}" required maxlength="191" class="campo-formulario" autocomplete="off">
            <x-erro-campo campo="email" />
        </div>

        <div>
            <label for="senha" class="rotulo-formulario">Senha {{ $usuario->exists ? '' : '*' }}</label>
            <input id="senha" name="senha" type="password" minlength="8" @required(! $usuario->exists) class="campo-formulario" autocomplete="new-password"
                   @if ($usuario->exists) placeholder="Deixe em branco para manter" @endif>
            <x-erro-campo campo="senha" />
        </div>

        <div>
            <label for="senha_confirmation" class="rotulo-formulario">Confirmar senha</label>
            <input id="senha_confirmation" name="senha_confirmation" type="password" minlength="8" class="campo-formulario" autocomplete="new-password">
        </div>

        <div class="space-y-2 sm:col-span-2">
            <label class="flex items-center gap-2 text-sm">
                <input type="checkbox" name="ativo" value="1" @checked(old('ativo', $usuario->ativo)) class="caixa-selecao">
                Usuário ativo (pode acessar o sistema e receber novas demandas)
            </label>
            <x-erro-campo campo="ativo" />

            <label class="flex items-center gap-2 text-sm">
                <input type="checkbox" name="administrador" value="1" @checked(old('administrador', $usuario->administrador)) class="caixa-selecao">
                Administrador (gerencia empresas e usuários e pode excluir demandas)
            </label>
            <x-erro-campo campo="administrador" />

            @if ($usuario->exists && $usuario->temDoisFatoresAtivo() && ! $usuario->is(auth()->user()))
                <label class="flex items-center gap-2 text-sm">
                    <input type="checkbox" name="redefinir_dois_fatores" value="1" class="caixa-selecao">
                    Redefinir a autenticação em dois fatores (o usuário perdeu o celular e os códigos de recuperação)
                </label>
                <x-erro-campo campo="redefinir_dois_fatores" />
            @endif
        </div>

        {{-- Acesso às empresas: define quais demandas o usuário vê. --}}
        @php $empresasMarcadas = array_map('intval', (array) old('empresas', $empresasDoUsuario)); @endphp
        <fieldset class="space-y-2 rounded-lg border border-line p-3 sm:col-span-2" data-acesso-empresas>
            <legend class="px-1 text-sm font-medium">Acesso às empresas</legend>
            <p class="text-xs text-ink-subtle">O usuário vê e recebe apenas demandas das empresas liberadas. Administradores acessam todas.</p>

            <label class="flex items-center gap-2 text-sm">
                <input type="checkbox" name="acessa_todas_as_empresas" value="1" class="caixa-selecao" data-acessa-todas
                       @checked(old('acessa_todas_as_empresas', $usuario->acessa_todas_as_empresas))>
                Todas as empresas, inclusive as cadastradas no futuro
            </label>

            <div class="grid max-h-48 gap-1 overflow-y-auto rounded-lg bg-canvas p-2 sm:grid-cols-2" data-lista-empresas-do-usuario>
                @forelse ($empresas as $empresa)
                    <label class="flex items-center gap-2 text-sm">
                        <input type="checkbox" name="empresas[]" value="{{ $empresa->id }}" class="caixa-selecao"
                               @checked(in_array($empresa->id, $empresasMarcadas, true))>
                        <span class="truncate">{{ $empresa->nome }}</span>
                        @unless ($empresa->ativo)<span class="text-xs text-ink-subtle">(inativa)</span>@endunless
                    </label>
                @empty
                    <p class="text-sm text-ink-subtle">Nenhuma empresa cadastrada.</p>
                @endforelse
            </div>
            <x-erro-campo campo="empresas" />
        </fieldset>

        {{-- Cofre de senhas. Administradores já têm as duas permissões (mas nunca veem credenciais privadas de outras pessoas). --}}
        @php
            $permissoesDoCofre = (array) old('cofre', $usuario->exists
                ? $usuario->permissoes->map(fn ($registro) => $registro->permissao->value)->all()
                : []);
        @endphp
        <fieldset class="space-y-2 rounded-lg border border-line p-3 sm:col-span-2">
            <legend class="px-1 text-sm font-medium">Cofre de senhas</legend>
            <p class="text-xs text-ink-subtle">Administradores já têm acesso. Credenciais privadas só são vistas por quem as criou.</p>
            <label class="flex items-start gap-2 text-sm">
                <input type="checkbox" name="cofre[]" value="acessar_cofre" class="caixa-selecao mt-0.5" @checked(in_array('acessar_cofre', $permissoesDoCofre, true))>
                <span>Acessar o cofre <span class="block text-xs text-ink-subtle">Guarda credenciais privadas e vê as das empresas que acessa.</span></span>
            </label>
            <label class="flex items-start gap-2 text-sm">
                <input type="checkbox" name="cofre[]" value="gerenciar_cofre" class="caixa-selecao mt-0.5" @checked(in_array('gerenciar_cofre', $permissoesDoCofre, true))>
                <span>Gerenciar credenciais das empresas <span class="block text-xs text-ink-subtle">Cria, edita e exclui as credenciais compartilhadas e vê quem acessou cada uma.</span></span>
            </label>
            <x-erro-campo campo="cofre" />
        </fieldset>

        <div class="flex justify-end gap-2 border-t border-line pt-4 sm:col-span-2">
            <button type="button" class="botao botao-secundario" data-fechar-modal>Cancelar</button>
            <button type="submit" class="botao botao-primario">Salvar</button>
        </div>
    </form>
@endsection

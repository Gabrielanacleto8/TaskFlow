@extends('layouts.app')

@section('titulo', 'Segurança da conta')
@section('subtitulo', 'Autenticação em dois fatores: além da senha, o login pede um código do seu celular.')

@section('conteudo')
    <div class="max-w-2xl space-y-6">
        @if ($obrigatorio && ! $usuario->temDoisFatoresAtivo())
            <p role="alert" class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
                Administradores precisam ativar a autenticação em dois fatores para continuar usando o sistema.
            </p>
        @endif

        @if ($codigosDeRecuperacao)
            <section class="cartao-painel space-y-3 p-5">
                <h2 class="text-base font-semibold">Guarde os seus códigos de recuperação</h2>
                <p class="text-sm text-slate-600">
                    Cada código vale uma única vez e substitui o código do aplicativo se você perder o celular.
                    Guarde-os em um gerenciador de senhas. <strong>Eles não serão exibidos novamente.</strong>
                </p>
                <ul class="grid grid-cols-2 gap-2 font-mono text-sm">
                    @foreach ($codigosDeRecuperacao as $codigo)
                        <li class="rounded-lg border border-slate-200 px-3 py-1.5">{{ $codigo }}</li>
                    @endforeach
                </ul>
            </section>
        @endif

        @if ($usuario->temDoisFatoresAtivo())
            <section class="cartao-painel space-y-4 p-5">
                <div>
                    <h2 class="text-base font-semibold">Dois fatores ativado</h2>
                    <p class="mt-1 text-sm text-slate-600">
                        Ativado em {{ $usuario->dois_fatores_confirmado_em->format('d/m/Y \à\s H:i') }}.
                        Códigos de recuperação restantes: <strong>{{ $codigosRestantes }}</strong>.
                    </p>
                </div>

                <form method="POST" action="{{ route('conta.dois-fatores.codigos') }}" class="space-y-2">
                    @csrf
                    <label for="senha_atual_codigos" class="rotulo-formulario">Gerar novos códigos de recuperação (confirme a senha)</label>
                    <div class="flex flex-wrap gap-2">
                        <input id="senha_atual_codigos" name="senha_atual" type="password" required autocomplete="current-password" class="campo-formulario max-w-xs">
                        <button type="submit" class="botao botao-secundario">Gerar novos códigos</button>
                    </div>
                </form>

                @unless ($obrigatorio)
                    <form method="POST" action="{{ route('conta.dois-fatores.desativar') }}" class="space-y-2 border-t border-slate-200 pt-4">
                        @csrf
                        @method('DELETE')
                        <label for="senha_atual_desativar" class="rotulo-formulario">Desativar dois fatores (confirme a senha)</label>
                        <div class="flex flex-wrap gap-2">
                            <input id="senha_atual_desativar" name="senha_atual" type="password" required autocomplete="current-password" class="campo-formulario max-w-xs">
                            <button type="submit" class="botao botao-secundario">Desativar</button>
                        </div>
                    </form>
                @endunless
                <x-erro-campo campo="senha_atual" />
            </section>
        @else
            <section class="cartao-painel space-y-4 p-5">
                <ol class="list-decimal space-y-3 pl-5 text-sm text-slate-700">
                    <li>
                        Instale um aplicativo autenticador no celular (Google Authenticator, Microsoft Authenticator, Authy, 1Password...).
                    </li>
                    <li>
                        No aplicativo, escolha <em>adicionar conta</em> &rarr; <em>inserir chave de configuração</em> e informe:
                        <dl class="mt-2 grid grid-cols-[auto_1fr] gap-x-3 gap-y-1">
                            <dt class="text-slate-500">Conta</dt><dd>{{ $usuario->email }}</dd>
                            <dt class="text-slate-500">Chave</dt><dd class="font-mono break-all select-all">{{ $segredoFormatado }}</dd>
                            <dt class="text-slate-500">Tipo</dt><dd>Baseada em tempo (TOTP)</dd>
                        </dl>
                        <p class="mt-2">
                            No celular, você também pode tocar em <a href="{{ $uriDeConfiguracao }}" class="underline">abrir no aplicativo autenticador</a>.
                        </p>
                    </li>
                    <li>Digite abaixo o código de 6 dígitos que o aplicativo mostrar.</li>
                </ol>

                <form method="POST" action="{{ route('conta.dois-fatores.ativar') }}" class="space-y-2">
                    @csrf
                    <label for="codigo" class="rotulo-formulario">Código do aplicativo</label>
                    <div class="flex flex-wrap gap-2">
                        <input id="codigo" name="codigo" type="text" inputmode="numeric" autocomplete="one-time-code" maxlength="20" required
                               class="campo-formulario max-w-40 tracking-widest">
                        <button type="submit" class="botao botao-primario">Ativar</button>
                    </div>
                    <x-erro-campo campo="codigo" />
                </form>
            </section>
        @endif
    </div>
@endsection

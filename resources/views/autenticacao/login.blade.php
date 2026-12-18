<!DOCTYPE html>
<html lang="pt-BR">
<head>
    @include('layouts.cabecalho-html')
</head>
<body class="flex min-h-screen items-center justify-center bg-canvas p-4 text-ink antialiased">
    <main class="w-full max-w-sm">
        <div class="mb-6 flex justify-center">
            <span class="text-lg font-bold tracking-wide uppercase">{{ config('app.name') }}</span>
        </div>

        <form method="POST" action="{{ route('login.entrar') }}" class="cartao-painel space-y-4 p-6">
            @csrf
            <div>
                <h1 class="text-base font-semibold">Entrar</h1>
                <p class="mt-1 text-sm text-ink-muted">Acesse o gerenciador de demandas.</p>
            </div>

            @if (session('erro'))
                <p role="alert" class="rounded-botao border border-danger/30 bg-danger-subtle px-4 py-3 text-sm text-danger">{{ session('erro') }}</p>
            @endif

            <div>
                <label for="email" class="rotulo-formulario">E-mail</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="username" class="campo-formulario">
                <x-erro-campo campo="email" />
            </div>

            <div>
                <label for="senha" class="rotulo-formulario">Senha</label>
                <input id="senha" name="senha" type="password" required autocomplete="current-password" class="campo-formulario">
                <x-erro-campo campo="senha" />
            </div>

            <label class="flex items-center gap-2 text-sm text-ink-muted">
                <input type="checkbox" name="lembrar" value="1" class="caixa-selecao"> Manter conectado
            </label>

            <button type="submit" class="botao botao-primario w-full">Entrar</button>
        </form>
    </main>
</body>
</html>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    @include('layouts.cabecalho-html')
</head>
<body class="flex min-h-screen items-center justify-center bg-canvas p-4 text-slate-900 antialiased">
    <main class="w-full max-w-sm">
        <div class="mb-6 flex justify-center">
            <span class="text-lg font-bold tracking-wide uppercase">{{ config('app.name') }}</span>
        </div>

        <form method="POST" action="{{ route('login.dois-fatores.confirmar') }}" class="cartao-painel space-y-4 p-6">
            @csrf
            <div>
                <h1 class="text-base font-semibold">Verificação em dois fatores</h1>
                <p class="mt-1 text-sm text-slate-600">
                    Digite o código de 6 dígitos do aplicativo autenticador. Sem acesso ao celular, use um dos códigos de recuperação.
                </p>
            </div>

            @if (session('erro'))
                <p role="alert" class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-900">{{ session('erro') }}</p>
            @endif

            <div>
                <label for="codigo" class="rotulo-formulario">Código</label>
                <input id="codigo" name="codigo" type="text" required autofocus autocomplete="one-time-code"
                       inputmode="text" maxlength="20" class="campo-formulario tracking-widest">
                <x-erro-campo campo="codigo" />
            </div>

            <button type="submit" class="botao botao-primario w-full">Confirmar</button>
            <a href="{{ route('login') }}" class="block text-center text-sm text-slate-600 underline">Voltar ao login</a>
        </form>
    </main>
</body>
</html>

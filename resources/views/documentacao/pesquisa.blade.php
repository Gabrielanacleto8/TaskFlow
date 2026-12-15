@extends('layouts.app')

@section('titulo', 'Pesquisar na documentação')

@section('conteudo')
    <form method="GET" action="{{ route('documentacao.pesquisa') }}" class="mb-6 flex gap-2" role="search">
        <label for="termo" class="sr-only">Termo</label>
        <div class="relative w-full sm:max-w-xl">
            <x-icone nome="pesquisar" class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-slate-400" />
            <input id="termo" type="search" name="termo" value="{{ $termo }}" minlength="2" maxlength="100" autofocus
                   placeholder="Título, conteúdo, tag, sistema, processo..." class="campo-formulario pl-9">
        </div>
        <button type="submit" class="botao botao-primario">Pesquisar</button>
    </form>

    @if (mb_strlen($termo) < 2)
        <p class="text-sm text-slate-500">Digite ao menos 2 caracteres. A pesquisa considera apenas o que você tem permissão de ver.</p>
    @elseif ($grupos === [])
        <p class="text-sm text-slate-500">Nada encontrado para "{{ $termo }}".</p>
    @else
        <div class="grid gap-6 lg:grid-cols-2">
            @foreach ($grupos as $rotulo => $grupo)
                <section class="cartao-painel">
                    <div class="flex items-center justify-between border-b border-slate-200 px-4 py-3">
                        <h2 class="text-sm font-semibold">{{ $rotulo }} <span class="font-normal text-slate-500">({{ $grupo['itens']->count() }})</span></h2>
                        <a href="{{ $grupo['mais'] }}" class="text-sm text-slate-600 hover:underline">Ver todos</a>
                    </div>
                    <ul class="divide-y divide-slate-200">
                        @foreach ($grupo['itens'] as $item)
                            <li>
                                @if ($grupo['tipo'] === 'documento')
                                    <a href="{{ route('documentacao.documentos.show', $item) }}" class="block px-4 py-2.5 hover:bg-slate-50">
                                        <span class="font-medium">{{ $item->titulo }}</span>
                                        <span class="block text-xs text-slate-500">{{ $item->tipo->rotulo() }}@if ($item->categoria) · {{ $item->categoria->nome }}@endif · {{ $item->status->rotulo() }}</span>
                                    </a>
                                @else
                                    <a href="{{ route('documentacao.'.($grupo['tipo'] === 'processo' ? 'processos' : 'fluxogramas').'.show', $item) }}" class="block px-4 py-2.5 hover:bg-slate-50">
                                        <span class="font-medium">{{ $item->nome }}</span>
                                        @if ($item->descricao)<span class="block truncate text-xs text-slate-500">{{ $item->descricao }}</span>@endif
                                    </a>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endforeach
        </div>
    @endif
@endsection

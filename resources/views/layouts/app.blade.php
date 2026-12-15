@php
    $usuarioAutenticado = auth()->user();

    $itensDoMenu = array_filter([
        ['rota' => 'dashboard', 'ativo' => 'dashboard', 'rotulo' => 'Dashboard', 'icone' => 'painel'],
        ['rota' => 'acompanhamento', 'ativo' => ['demandas.kanban', 'demandas.index'], 'rotulo' => 'Acompanhamento', 'icone' => 'kanban'],
        ['rota' => 'demandas.historico', 'ativo' => 'demandas.historico', 'rotulo' => 'Histórico', 'icone' => 'historico'],
        $usuarioAutenticado->can('viewAny', App\Models\Empresa::class)
            ? ['rota' => 'empresas.index', 'ativo' => 'empresas.*', 'rotulo' => 'Empresas', 'icone' => 'empresa'] : null,
        $usuarioAutenticado->can('viewAny', App\Models\Usuario::class)
            ? ['rota' => 'usuarios.index', 'ativo' => 'usuarios.*', 'rotulo' => 'Usuários', 'icone' => 'usuarios'] : null,
    ]);

    // Central de Documentação: cada item só aparece com a permissão correspondente (o backend também verifica).
    $itensDaDocumentacao = array_filter([
        $usuarioAutenticado->can('viewAny', App\Models\Documento::class)
            ? ['rota' => 'documentacao.visao-geral', 'ativo' => 'documentacao.visao-geral', 'rotulo' => 'Visão geral', 'icone' => 'livro'] : null,
        $usuarioAutenticado->can('viewAny', App\Models\Documento::class)
            ? ['rota' => 'documentacao.documentos.index', 'ativo' => ['documentacao.documentos.*', 'documentacao.versoes.*'], 'rotulo' => 'Documentos', 'icone' => 'documentos'] : null,
        $usuarioAutenticado->can('viewAny', App\Models\Processo::class) && Illuminate\Support\Facades\Route::has('documentacao.processos.index')
            ? ['rota' => 'documentacao.processos.index', 'ativo' => 'documentacao.processos.*', 'rotulo' => 'Processos', 'icone' => 'processo'] : null,
        $usuarioAutenticado->can('viewAny', App\Models\Fluxograma::class) && Illuminate\Support\Facades\Route::has('documentacao.fluxogramas.index')
            ? ['rota' => 'documentacao.fluxogramas.index', 'ativo' => 'documentacao.fluxogramas.*', 'rotulo' => 'Fluxogramas', 'icone' => 'fluxograma'] : null,
        $usuarioAutenticado->can('viewAny', App\Models\Documento::class) && Illuminate\Support\Facades\Route::has('documentacao.aprovacoes')
            ? ['rota' => 'documentacao.aprovacoes', 'ativo' => ['documentacao.aprovacoes', 'documentacao.revisoes'], 'rotulo' => 'Aprovações', 'icone' => 'aprovacao'] : null,
        $usuarioAutenticado->can('viewAny', App\Models\ModeloDocumento::class) && Illuminate\Support\Facades\Route::has('documentacao.modelos.index')
            ? ['rota' => 'documentacao.modelos.index', 'ativo' => 'documentacao.modelos.*', 'rotulo' => 'Modelos', 'icone' => 'modelo'] : null,
        $usuarioAutenticado->can('viewAny', App\Models\CategoriaDocumento::class)
            ? ['rota' => 'documentacao.categorias.index', 'ativo' => 'documentacao.categorias.*', 'rotulo' => 'Categorias', 'icone' => 'etiqueta'] : null,
    ]);

    $classesDoLink = fn (bool $ativo) => 'flex w-full items-center gap-2.5 rounded-lg px-2.5 py-1.75 text-sm transition-colors lg:recolhido:justify-center '
        .'focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-slate-700 '
        .($ativo ? 'bg-slate-100 font-semibold text-slate-900' : 'text-slate-700 hover:bg-slate-100 hover:text-slate-900');
@endphp
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    @include('layouts.cabecalho-html')
</head>
<body class="min-h-screen bg-canvas text-slate-900 antialiased">
    <a href="#conteudo" class="sr-only rounded-lg bg-white px-4 py-2 text-sm font-medium shadow focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-50">
        Pular para o conteúdo
    </a>

    {{-- Fundo escurecido do menu em telas pequenas --}}
    <div class="fixed inset-0 z-30 hidden bg-black/40 data-[aberto=true]:block lg:hidden!" data-fundo-menu data-aberto="false"></div>

    {{-- Menu lateral: painel solto da borda. Em telas pequenas, desliza sobre o conteúdo. --}}
    <aside id="menu-lateral" aria-label="Menu lateral" data-menu-lateral data-aberto="false"
           class="fixed inset-y-2 left-2 z-40 flex w-60 flex-col rounded-xl border border-slate-200 bg-white shadow-xs
                  transition-[translate,visibility,width] duration-200 motion-reduce:transition-none lg:recolhido:w-16
                  max-lg:invisible max-lg:-translate-x-[110%] max-lg:shadow-xl
                  max-lg:data-[aberto=true]:visible max-lg:data-[aberto=true]:translate-x-0">
        <div class="relative flex items-center justify-center px-12 pt-4 pb-3 lg:px-3.5 lg:recolhido:px-2">
            <a href="{{ route('dashboard') }}" class="flex min-w-0 items-center gap-3 rounded-xl focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-slate-700"
               aria-label="{{ config('app.name') }}">
                <span class="truncate text-lg font-bold tracking-wide uppercase lg:recolhido:hidden">{{ config('app.name') }}</span>
                {{-- Recolhido, só as iniciais do nome. --}}
                <span class="hidden text-lg font-bold tracking-wide uppercase lg:recolhido:inline" aria-hidden="true">TF</span>
            </a>
            <button type="button" class="botao-icone absolute top-1/2 right-2.5 -translate-y-1/2 lg:hidden" data-alternar-menu aria-label="Fechar menu">
                <x-icone nome="fechar" />
            </button>
        </div>

        <nav class="flex-1 overflow-y-auto px-2.5 py-1.5" aria-label="Módulos do sistema">
            <p class="px-3 py-1.5 text-xs text-slate-500 lg:recolhido:sr-only">Demandas</p>
            <ul class="space-y-1">
                @foreach (array_slice($itensDoMenu, 0, 3) as $item)
                    @php $ativo = request()->routeIs(...(array) $item['ativo']); @endphp
                    <li>
                        <a href="{{ route($item['rota']) }}" title="{{ $item['rotulo'] }}" class="{{ $classesDoLink($ativo) }}" @if ($ativo) aria-current="page" @endif>
                            <x-icone :nome="$item['icone']" class="size-4.5 text-slate-800" /><span class="lg:recolhido:sr-only">{{ $item['rotulo'] }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>

            @if ($itensDaDocumentacao !== [])
                <p class="mt-2 border-t border-slate-200 px-3 pt-3 pb-1.5 text-xs text-slate-500 lg:recolhido:pt-2 lg:recolhido:pb-1"><span class="lg:recolhido:sr-only">Documentação</span></p>
                <ul class="space-y-1">
                    @foreach ($itensDaDocumentacao as $item)
                        @php $ativo = request()->routeIs(...(array) $item['ativo']); @endphp
                        <li>
                            <a href="{{ route($item['rota']) }}" title="{{ $item['rotulo'] }}" class="{{ $classesDoLink($ativo) }}" @if ($ativo) aria-current="page" @endif>
                                <x-icone :nome="$item['icone']" class="size-4.5 text-slate-800" /><span class="lg:recolhido:sr-only">{{ $item['rotulo'] }}</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endif

            @if (count($itensDoMenu) > 3)
                <p class="mt-2 border-t border-slate-200 px-3 pt-3 pb-1.5 text-xs text-slate-500 lg:recolhido:pt-2 lg:recolhido:pb-1"><span class="lg:recolhido:sr-only">Cadastros</span></p>
                <ul class="space-y-1">
                    @foreach (array_slice($itensDoMenu, 3) as $item)
                        @php $ativo = request()->routeIs(...(array) $item['ativo']); @endphp
                        <li>
                            <a href="{{ route($item['rota']) }}" title="{{ $item['rotulo'] }}" class="{{ $classesDoLink($ativo) }}" @if ($ativo) aria-current="page" @endif>
                                <x-icone :nome="$item['icone']" class="size-4.5 text-slate-800" /><span class="lg:recolhido:sr-only">{{ $item['rotulo'] }}</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endif
        </nav>

        <div class="space-y-0.5 border-t border-slate-200 p-2.5 lg:recolhido:px-2">
            <a href="{{ route('conta.seguranca') }}" title="Segurança da conta" class="{{ $classesDoLink(request()->routeIs('conta.*')) }}"
               @if (request()->routeIs('conta.*')) aria-current="page" @endif>
                <x-icone nome="cadeado" class="size-4.5 text-slate-800" /><span class="lg:recolhido:sr-only">Segurança da conta</span>
            </a>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="{{ $classesDoLink(false) }} cursor-pointer" title="Sair">
                    <x-icone nome="sair" class="size-4.5 text-slate-800" /><span class="lg:recolhido:sr-only">Sair</span>
                </button>
            </form>
            <div class="flex items-center gap-3 rounded-xl px-2 py-1.5 lg:recolhido:justify-center lg:recolhido:px-0" title="{{ $usuarioAutenticado->nome }}">
                <x-iniciais :nome="$usuarioAutenticado->nome" class="size-8 rounded-xl text-xs" />
                <span class="min-w-0 leading-tight lg:recolhido:sr-only">
                    <span class="block truncate text-sm font-medium">{{ $usuarioAutenticado->nome }}</span>
                    <span class="block truncate text-xs text-slate-500">{{ $usuarioAutenticado->administrador ? 'Administrador' : 'Usuário' }}</span>
                </span>
            </div>
        </div>
    </aside>

    {{-- Conteúdo em um painel branco arredondado ao lado do menu --}}
    <div class="flex min-h-screen flex-col transition-[padding] duration-200 motion-reduce:transition-none lg:p-2 lg:pl-64 lg:recolhido:pl-20">
        <div class="flex flex-1 flex-col bg-white lg:rounded-xl lg:border lg:border-slate-200 lg:shadow-xs">
            <header class="sticky top-0 z-20 flex items-center gap-2 border-b border-slate-200 bg-white px-4 py-2.5 lg:static lg:rounded-t-xl">
                <button type="button" class="botao-icone lg:hidden" data-alternar-menu aria-controls="menu-lateral" aria-label="Abrir menu">
                    <x-icone nome="menu" />
                </button>
                {{-- Recolhe o menu lateral para uma faixa só com ícones (telas grandes). A escolha fica salva no navegador. --}}
                <button type="button" class="botao-icone max-lg:hidden" data-recolher-menu aria-controls="menu-lateral"
                        aria-label="Recolher menu lateral" title="Recolher menu lateral">
                    <x-icone nome="recolher" class="size-4.5 transition-transform recolhido:rotate-180" />
                </button>
                <span class="min-w-0 truncate text-sm font-medium">@yield('titulo')</span>

                <div class="ml-auto flex shrink-0 items-center gap-1">
                    <button type="button" class="botao-icone" data-alternar-tema aria-label="Alternar modo escuro" title="Alternar modo escuro">
                        <x-icone nome="lua" class="dark:hidden" />
                        <x-icone nome="sol" class="hidden dark:block" />
                    </button>
                    <span class="flex items-center gap-2 rounded-lg px-2 py-1 text-sm text-slate-700">
                        <x-iniciais :nome="$usuarioAutenticado->nome" class="size-7 rounded-lg text-xs" />
                        <span class="max-sm:sr-only">{{ Illuminate\Support\Str::of($usuarioAutenticado->nome)->before(' ') }}</span>
                    </span>
                    <form method="POST" action="{{ route('logout') }}" class="max-lg:hidden">
                        @csrf
                        <button type="submit" class="botao botao-secundario px-2.5 py-1 text-xs">Sair</button>
                    </form>
                </div>
            </header>

            <main id="conteudo" class="w-full flex-1 px-4 py-6 lg:px-8">
                <div class="mb-6 flex flex-wrap items-start justify-between gap-3">
                    <div class="min-w-0">
                        <h1 class="@yield('classes_do_titulo', 'text-xl font-semibold tracking-tight')">@yield('titulo')</h1>
                        @hasSection('subtitulo')
                            <p class="@yield('classes_do_subtitulo', 'mt-1 text-sm text-slate-600')">@yield('subtitulo')</p>
                        @endif
                    </div>
                    <div class="flex flex-wrap gap-2">@yield('acoes')</div>
                </div>

                @yield('conteudo')
                @hasSection('rodape')
                    <div class="mt-6 flex flex-wrap items-center gap-2 border-t border-slate-200 pt-4">@yield('rodape')</div>
                @endif
            </main>
        </div>
    </div>

    {{-- Janela modal genérica: o conteúdo (cadastros, edição e detalhes) é carregado sob demanda. --}}
    {{-- O título de cada conteúdo tem id="titulo-modal". Os detalhes da demanda (.modal-demanda) usam 640px. --}}
    <dialog class="m-auto w-[calc(100%-2rem)] max-w-2xl rounded-modal border-0 bg-surface p-0 text-ink shadow-modal backdrop:bg-overlay has-[.modal-demanda]:max-w-160"
            aria-labelledby="titulo-modal" aria-modal="true" data-modal>
        <div data-conteudo-modal></div>
    </dialog>

    {{-- Confirmação de ações destrutivas --}}
    <dialog class="ds m-auto w-[calc(100%-2rem)] max-w-md rounded-modal border-0 bg-surface p-0 shadow-modal backdrop:bg-overlay"
            aria-labelledby="titulo-confirmacao" aria-describedby="mensagem-confirmacao" aria-modal="true" data-dialogo-confirmacao>
        <div class="px-6 pt-5">
            <h2 id="titulo-confirmacao" class="text-body-strong">Confirmar ação</h2>
        </div>
        <p id="mensagem-confirmacao" class="px-6 pt-2 pb-5 text-body text-ink-muted" data-mensagem-confirmacao></p>
        <div class="flex justify-end gap-2 border-t border-line bg-subtle px-6 py-4">
            <button type="button" class="ds-botao ds-botao-secundario" data-cancelar-confirmacao>Cancelar</button>
            {{-- O texto vem de data-rotulo-confirmacao do botão que pediu a confirmação (padrão: "Confirmar"). --}}
            <button type="button" class="ds-botao ds-botao-perigo" data-aceitar-confirmacao>Confirmar</button>
        </div>
    </dialog>

    {{-- Notificações das operações --}}
    <div class="pointer-events-none fixed right-4 bottom-4 z-50 flex w-[calc(100%-2rem)] max-w-sm flex-col gap-2" data-area-notificacoes
         data-sucesso="{{ session('sucesso') }}" data-erro="{{ session('erro') }}"></div>
</body>
</html>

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

    $itensDoCofre = array_filter([
        $usuarioAutenticado->can('viewAny', App\Models\Credencial::class)
            ? ['rota' => 'cofre.index', 'ativo' => ['cofre.index', 'cofre.show', 'cofre.create', 'cofre.edit'], 'rotulo' => 'Cofre de senhas', 'icone' => 'chave'] : null,
        $usuarioAutenticado->can('verRegistroGeral', App\Models\Credencial::class)
            ? ['rota' => 'cofre.registros', 'ativo' => 'cofre.registros', 'rotulo' => 'Registro de acessos', 'icone' => 'historico'] : null,
    ]);

    $gruposDoMenu = array_filter([
        'Demandas' => array_slice($itensDoMenu, 0, 3),
        'Documentação' => $itensDaDocumentacao,
        'Segurança' => $itensDoCofre,
        'Cadastros' => array_slice($itensDoMenu, 3),
    ]);

    // Opções da busca da barra superior: todas as telas do menu e algumas ações.
    $acoesDaBusca = array_filter([
        $usuarioAutenticado->can('create', App\Models\Demanda::class)
            ? ['rotulo' => 'Nova demanda', 'icone' => 'mais', 'atributos' => 'data-abrir-modal="'.e(route('demandas.create')).'"'] : null,
        ['rotulo' => 'Alternar modo escuro', 'icone' => 'lua', 'atributos' => 'data-alternar-tema'],
    ]);

    $partesDoNome = preg_split('/\s+/', trim($usuarioAutenticado->nome));
    $iniciaisDoUsuario = mb_strtoupper(mb_substr($partesDoNome[0], 0, 1).(count($partesDoNome) > 1 ? mb_substr(end($partesDoNome), 0, 1) : ''));
@endphp
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    @include('layouts.cabecalho-html')
</head>
<body class="min-h-screen bg-canvas font-ui text-ink antialiased">
    <a href="#conteudo" class="sr-only rounded-botao bg-surface px-4 py-2 text-sm font-medium shadow focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-50">
        Pular para o conteúdo
    </a>

    {{-- Fundo escurecido do menu em telas pequenas --}}
    <div class="fixed inset-0 z-30 hidden bg-overlay data-[aberto=true]:block lg:hidden!" data-fundo-menu data-aberto="false"></div>

    {{-- Menu lateral escuro, colado à borda. Em telas pequenas, desliza sobre o conteúdo. --}}
    <aside id="menu-lateral" aria-label="Menu lateral" data-menu-lateral data-aberto="false"
           class="ds fixed inset-y-0 left-0 z-40 flex w-62 flex-col bg-nav text-nav-ink
                  transition-[translate,visibility,width] duration-200 motion-reduce:transition-none lg:recolhido:w-16
                  max-lg:invisible max-lg:-translate-x-full max-lg:shadow-xl
                  max-lg:data-[aberto=true]:visible max-lg:data-[aberto=true]:translate-x-0">
        <div class="flex h-14 shrink-0 items-center gap-2.5 px-4 lg:recolhido:justify-center lg:recolhido:px-0">
            <a href="{{ route('dashboard') }}" class="flex min-w-0 items-center gap-2.5 rounded-botao" aria-label="{{ config('app.name') }} — início">
                <img src="{{ asset('logo.svg') }}" alt="" class="size-8 shrink-0 rounded-botao">
                <span class="truncate text-title-md tracking-wide text-nav-ink-active uppercase lg:recolhido:hidden">{{ config('app.name') }}</span>
            </a>
            <button type="button" class="ml-auto inline-flex size-8 cursor-pointer items-center justify-center rounded-botao text-nav-ink hover:bg-nav-hover hover:text-nav-ink-active lg:hidden"
                    data-alternar-menu aria-label="Fechar menu">
                <x-icone nome="fechar" />
            </button>
        </div>

        <nav class="flex-1 overflow-y-auto px-3 pb-3 lg:recolhido:px-2" aria-label="Módulos do sistema">
            @foreach ($gruposDoMenu as $grupo => $itens)
                <p class="nav-grupo {{ $loop->first ? 'pt-2 lg:recolhido:hidden' : '' }}"><span class="lg:recolhido:sr-only">{{ $grupo }}</span></p>
                <ul class="space-y-0.5">
                    @foreach ($itens as $item)
                        @php $ativo = request()->routeIs(...(array) $item['ativo']); @endphp
                        <li>
                            <a href="{{ route($item['rota']) }}" title="{{ $item['rotulo'] }}" class="nav-link" @if ($ativo) aria-current="page" @endif>
                                <x-icone :nome="$item['icone']" /><span class="truncate lg:recolhido:sr-only">{{ $item['rotulo'] }}</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endforeach
        </nav>

        {{-- Recolhe o menu para uma faixa só com ícones (telas grandes). A escolha fica salva no navegador. --}}
        <div class="border-t border-nav-line p-3 max-lg:hidden lg:recolhido:px-2">
            <button type="button" class="nav-link cursor-pointer" data-recolher-menu aria-controls="menu-lateral" title="Recolher menu lateral">
                <x-icone nome="recolher" class="transition-transform recolhido:rotate-180" />
                <span class="lg:recolhido:sr-only">Recolher menu</span>
            </button>
        </div>
    </aside>

    <div class="flex min-h-screen flex-col transition-[padding] duration-200 motion-reduce:transition-none lg:pl-62 lg:recolhido:pl-16">
        <header class="ds sticky top-0 z-20 flex h-14 shrink-0 items-center gap-3 border-b border-line bg-surface px-4 lg:px-5">
            <button type="button" class="ds-botao-icone lg:hidden" data-alternar-menu aria-controls="menu-lateral" aria-label="Abrir menu">
                <x-icone nome="menu" />
            </button>
            <span class="min-w-0 truncate text-title-md lg:w-52 lg:shrink-0">@yield('titulo')</span>

            {{-- Busca de telas e ações (Ctrl K) --}}
            <div class="relative w-full max-w-96 max-md:hidden" data-busca-global>
                <x-icone nome="pesquisar" class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-ink-subtle" />
                <input type="text" role="combobox" autocomplete="off" spellcheck="false"
                       aria-label="Buscar telas e ações" aria-expanded="false" aria-controls="resultados-busca-global" aria-autocomplete="list"
                       placeholder="Buscar telas e ações" data-campo-busca-global
                       class="h-8 w-full rounded-botao border border-line-strong bg-surface pr-16 pl-9 text-body text-ink placeholder:text-ink-subtle">
                <kbd class="ds-tecla pointer-events-none absolute top-1/2 right-2 -translate-y-1/2">Ctrl K</kbd>

                <div id="resultados-busca-global" role="listbox" aria-label="Telas e ações" hidden
                     class="absolute inset-x-0 top-full z-30 mt-1 max-h-96 overflow-y-auto rounded-card border border-line bg-surface p-1 shadow-modal">
                    @foreach ($gruposDoMenu as $grupo => $itens)
                        @foreach ($itens as $item)
                            <a href="{{ route($item['rota']) }}" id="busca-global-{{ $loop->parent->index }}-{{ $loop->index }}" role="option" aria-selected="false"
                               class="busca-global-opcao" data-opcao-busca-global>
                                <x-icone :nome="$item['icone']" class="size-4 text-ink-subtle" />
                                <span class="min-w-0 flex-1 truncate">{{ $item['rotulo'] }}</span>
                                <span class="text-caption text-ink-subtle">{{ $grupo }}</span>
                            </a>
                        @endforeach
                    @endforeach
                    <a href="{{ route('conta.seguranca') }}" id="busca-global-conta" role="option" aria-selected="false" class="busca-global-opcao" data-opcao-busca-global>
                        <x-icone nome="cadeado" class="size-4 text-ink-subtle" />
                        <span class="min-w-0 flex-1 truncate">Segurança da conta</span>
                        <span class="text-caption text-ink-subtle">Conta</span>
                    </a>
                    @foreach ($acoesDaBusca as $acao)
                        <button type="button" id="busca-global-acao-{{ $loop->index }}" role="option" aria-selected="false" class="busca-global-opcao" data-opcao-busca-global {!! $acao['atributos'] !!}>
                            <x-icone :nome="$acao['icone']" class="size-4 text-ink-subtle" />
                            <span class="min-w-0 flex-1 truncate">{{ $acao['rotulo'] }}</span>
                            <span class="text-caption text-ink-subtle">Ação</span>
                        </button>
                    @endforeach
                    <p class="px-2.5 py-2 text-body text-ink-subtle" data-busca-global-vazia hidden>Nada encontrado.</p>
                </div>
            </div>

            <div class="ml-auto flex shrink-0 items-center gap-2">
                <button type="button" class="ds-botao-icone" data-alternar-tema aria-label="Alternar modo escuro" title="Alternar modo escuro">
                    <x-icone nome="lua" class="size-4.5 dark:hidden" />
                    <x-icone nome="sol" class="hidden size-4.5 dark:block" />
                </button>
                <button type="button" popovertarget="menu-do-usuario" aria-label="Conta de {{ $usuarioAutenticado->nome }}" title="{{ $usuarioAutenticado->nome }}"
                        class="inline-flex size-8 cursor-pointer items-center justify-center rounded-full bg-accent text-label text-white hover:opacity-90 dark:text-on-primary">
                    {{ $iniciaisDoUsuario }}
                </button>
                <div popover id="menu-do-usuario" class="ds ds-menu w-60" data-menu-flutuante>
                    <div class="border-b border-line px-2 pt-1.5 pb-2.5">
                        <p class="truncate text-body-strong">{{ $usuarioAutenticado->nome }}</p>
                        <p class="truncate text-caption text-ink-subtle">{{ $usuarioAutenticado->administrador ? 'Administrador' : 'Usuário' }}</p>
                    </div>
                    <div class="pt-1">
                        <a href="{{ route('conta.seguranca') }}" class="ds-item-menu"><x-icone nome="cadeado" class="size-4 text-ink-subtle" />Segurança da conta</a>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="ds-item-menu"><x-icone nome="sair" class="size-4 text-ink-subtle" />Sair</button>
                        </form>
                    </div>
                </div>
            </div>
        </header>

        <main id="conteudo" class="w-full flex-1 px-4 py-6 lg:px-8">
            <div class="mb-6 flex flex-wrap items-start justify-between gap-3">
                <div class="min-w-0">
                    <h1 class="@yield('classes_do_titulo', 'text-xl font-semibold tracking-tight')">@yield('titulo')</h1>
                    @hasSection('subtitulo')
                        <p class="@yield('classes_do_subtitulo', 'mt-1 text-sm text-ink-muted')">@yield('subtitulo')</p>
                    @endif
                </div>
                <div class="flex flex-wrap gap-2">@yield('acoes')</div>
            </div>

            @yield('conteudo')
            @hasSection('rodape')
                <div class="mt-6 flex flex-wrap items-center gap-2 border-t border-line pt-4">@yield('rodape')</div>
            @endif
        </main>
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

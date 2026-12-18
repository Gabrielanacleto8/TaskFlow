@extends('layouts.app')

@section('titulo', 'Acompanhamento')
@section('classes_do_titulo', 'font-ui text-title-lg text-ink')
@section('classes_do_subtitulo', 'mt-1 font-ui text-caption text-ink-subtle')
{{-- Só demandas em aberto: as concluídas ficam no Histórico. O resumo segue os filtros aplicados. --}}
@section('subtitulo')
    {{ $demandas->total() }} em aberto · {{ $totalDeAtrasadas }} {{ $totalDeAtrasadas === 1 ? 'atrasada' : 'atrasadas' }}
@endsection

@section('acoes')
    <div class="ds flex flex-wrap items-center gap-2">
        @include('componentes.alternador-de-visualizacao')
        @can('create', App\Models\Demanda::class)
            <button type="button" class="ds-botao ds-botao-primario" data-abrir-modal="{{ route('demandas.create') }}">
                <x-icone nome="mais" traco="2" class="size-4" />Nova demanda
            </button>
        @endcan
    </div>
@endsection

@section('conteudo')
    @php
        $listaDeEmpresas = $empresasParaFiltro->pluck('nome', 'id')->all();
        $listaDeUsuarios = $usuariosParaFiltro->pluck('nome', 'id')->all();
        $listaDeModulos = $modulosParaFiltro->mapWithKeys(fn ($modulo) => [$modulo => $modulo])->all();
        $opcoesDeSituacaoDoPrazo = App\Http\Requests\FiltroDemandaRequest::OPCOES_DE_SITUACAO_DO_PRAZO;

        // Filtros da barra: cada um tem o seu painel (popover). Os principais viram botões na barra; os demais ficam no menu "+ Filtro"
        // (e aparecem na barra quando ativos). O título da coluna, quando há, abre o mesmo painel.
        $filtrosDaBarra = [
            ['coluna' => 'status', 'rotulo' => 'Status', 'icone' => 'circulo', 'principal' => true, 'tipo' => 'lista', 'chave' => 'status',
                'opcoes' => Illuminate\Support\Arr::except(App\Enums\StatusDemanda::opcoes(), App\Enums\StatusDemanda::Concluida->value)],
            ['coluna' => 'responsavel', 'rotulo' => 'Responsável', 'icone' => 'usuario', 'principal' => true, 'tipo' => 'lista', 'chave' => 'responsavel_id', 'opcoes' => $listaDeUsuarios],
            ['coluna' => 'prioridade', 'rotulo' => 'Prioridade', 'icone' => 'etiqueta', 'principal' => true, 'tipo' => 'lista', 'chave' => 'prioridade', 'opcoes' => App\Enums\PrioridadeDemanda::opcoes()],
            ['coluna' => 'prazo', 'rotulo' => 'Prazo', 'tipo' => 'lista', 'chave' => 'situacao_prazo', 'opcoes' => $opcoesDeSituacaoDoPrazo],
            ['coluna' => 'modulo', 'rotulo' => 'Módulo', 'tipo' => 'lista', 'chave' => 'modulo', 'opcoes' => $listaDeModulos],
            ['coluna' => 'tipo', 'rotulo' => 'Tipo', 'tipo' => 'lista', 'chave' => 'tipo', 'opcoes' => App\Enums\TipoDemanda::opcoes()],
            ['coluna' => 'empresa', 'rotulo' => 'Empresa', 'tipo' => 'lista', 'chave' => 'empresa_id', 'opcoes' => $listaDeEmpresas],
            ['coluna' => 'criado_em', 'rotulo' => 'Criada em', 'tipo' => 'periodo', 'chave' => null, 'opcoes' => []],
        ];

        $urlSem = function (array $chaves) {
            $parametros = request()->except([...$chaves, 'page']);

            return request()->url().($parametros === [] ? '' : '?'.http_build_query($parametros));
        };

        // Texto do chip ativo, ex.: "Responsável: Gabriel Anacleto".
        $textoDoFiltroAtivo = function (array $filtro) use ($filtros): ?string {
            if ($filtro['tipo'] === 'periodo') {
                $datas = [$filtros['data_inicial'] ?? null, $filtros['data_final'] ?? null];
                if (! array_filter($datas)) {
                    return null;
                }

                return $filtro['rotulo'].': '.collect($datas)->map(fn ($data) => $data ? Illuminate\Support\Carbon::parse($data)->format('d/m/Y') : '…')->implode(' a ');
            }

            if (blank($filtros[$filtro['chave']] ?? null)) {
                return null;
            }

            return $filtro['rotulo'].': '.collect((array) $filtros[$filtro['chave']])->map(fn ($valor) => $filtro['opcoes'][$valor] ?? $valor)->implode(', ');
        };
        $chavesDoFiltro = fn (array $filtro) => $filtro['tipo'] === 'periodo' ? ['data_inicial', 'data_final'] : [$filtro['chave']];
        $haFiltroAtivo = collect($filtrosDaBarra)->contains(fn ($filtro) => $textoDoFiltroAtivo($filtro) !== null) || filled($filtros['busca'] ?? null);

        $podeFinalizarEmLote = $demandas->isNotEmpty() && auth()->user()->can('update', $demandas->first());
        $colunasEscolhiveis = [
            'id' => '#', 'status' => 'Status', 'tipo' => 'Tipo', 'empresa' => 'Empresa', 'modulo' => 'Módulo', 'solicitante' => 'Solicitante',
            'responsavel' => 'Responsável', 'prioridade' => 'Prioridade', 'prazo' => 'Prazo', 'criado_em' => 'Criada em',
        ];
        $camposDaBusca = request()->except(['busca', 'page']);
        $urlSemFiltros = request()->url().(request()->hasAny(['ordenar', 'direcao', 'por_pagina']) ? '?'.http_build_query(request()->only(['ordenar', 'direcao', 'por_pagina'])) : '');
    @endphp

    <div class="ds" @if ($podeFinalizarEmLote) data-selecao-em-lote data-url-finalizar="{{ route('demandas.finalizar-em-lote') }}" @endif>
        @if ($errors->any())
            <p class="mb-3 text-body text-danger" role="alert">Filtro inválido: {{ $errors->first() }}</p>
        @endif

        <div class="overflow-hidden rounded-card border border-line bg-surface">
            {{-- Barra de ferramentas --}}
            <div class="flex flex-wrap items-center gap-2 border-b border-line p-3">
                <form method="GET" action="{{ route('demandas.index') }}" role="search" class="relative w-80 max-w-full">
                    @foreach ($camposDaBusca as $nome => $valor)
                        @foreach ((array) $valor as $item)
                            @if (is_scalar($item))
                                <input type="hidden" name="{{ is_array($valor) ? $nome.'[]' : $nome }}" value="{{ $item }}">
                            @endif
                        @endforeach
                    @endforeach
                    <label for="busca" class="sr-only">Buscar demandas</label>
                    <x-icone nome="pesquisar" traco="2" class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-ink-subtle" />
                    <input id="busca" type="search" name="busca" value="{{ $filtros['busca'] ?? '' }}" maxlength="100" autocomplete="off" data-atalho-busca
                           placeholder="Buscar por título, descrição ou solicitante" aria-keyshortcuts="/"
                           class="h-8 w-full rounded-botao border border-line-strong bg-surface pr-9 pl-9 text-body text-ink shadow-botao placeholder:text-ink-subtle">
                    <kbd class="ds-tecla pointer-events-none absolute top-1/2 right-2 -translate-y-1/2" aria-hidden="true">/</kbd>
                </form>

                {{-- Filtros principais: botão com seta; ativo, mostra o valor em azul. --}}
                @foreach ($filtrosDaBarra as $filtro)
                    @continue(! ($filtro['principal'] ?? false))
                    @php $textoAtivo = $textoDoFiltroAtivo($filtro); @endphp
                    <button type="button" class="ds-botao-filtro" popovertarget="filtro-coluna-{{ $filtro['coluna'] }}" @if ($textoAtivo) data-filtro-ativo @endif
                            title="{{ $textoAtivo ?? 'Filtrar por '.mb_strtolower($filtro['rotulo']) }}">
                        <x-icone :nome="$filtro['icone']" traco="2" class="size-4" />
                        <span class="truncate">{{ $textoAtivo ?? $filtro['rotulo'] }}</span>
                        <x-icone nome="seta-baixo" traco="2" class="size-3.5" />
                    </button>
                @endforeach

                {{-- Demais filtros, quando ativos: etiqueta com "x" para remover. --}}
                @foreach ($filtrosDaBarra as $filtro)
                    @continue($filtro['principal'] ?? false)
                    @php $textoAtivo = $textoDoFiltroAtivo($filtro); @endphp
                    @if ($textoAtivo)
                        <span class="ds-chip-filtro-ativo h-8">
                            <button type="button" class="h-full min-w-0 cursor-pointer truncate pr-1 pl-3" popovertarget="filtro-coluna-{{ $filtro['coluna'] }}"
                                    title="{{ $textoAtivo }}" aria-label="Alterar filtro {{ $textoAtivo }}">{{ $textoAtivo }}</button>
                            <a href="{{ $urlSem($chavesDoFiltro($filtro)) }}" class="grid h-full place-items-center pr-2.5 pl-1 hover:opacity-80"
                               aria-label="Remover filtro {{ $textoAtivo }}" title="Remover filtro">
                                <x-icone nome="fechar" traco="2" class="size-3" />
                            </a>
                        </span>
                    @endif
                @endforeach

                <button type="button" class="ds-botao-fantasma" popovertarget="menu-mais-filtros" data-ancora-filtros>
                    <x-icone nome="mais" traco="2" class="size-4" />Filtro
                </button>
                <div popover id="menu-mais-filtros" class="ds ds-menu" data-menu-flutuante>
                    @foreach ($filtrosDaBarra as $filtro)
                        @continue($filtro['principal'] ?? false)
                        <button type="button" class="ds-item-menu" popovertarget="filtro-coluna-{{ $filtro['coluna'] }}">{{ $filtro['rotulo'] }}</button>
                    @endforeach
                </div>

                @if ($haFiltroAtivo)
                    <a href="{{ $urlSemFiltros }}" class="ds-botao-fantasma">Limpar</a>
                @endif

                <div class="ml-auto flex items-center gap-2">
                    @include('componentes.seletor-de-colunas', ['tabela' => 'acompanhamento', 'colunas' => $colunasEscolhiveis])
                    @if ($podeFinalizarEmLote)
                        {{-- Modo de seleção: mostra as caixas e faz o clique na linha selecionar, em vez de abrir o modal. --}}
                        <button type="button" class="ds-botao ds-botao-secundario h-8 px-3" data-alternar-modo-selecao aria-pressed="false">
                            <x-icone nome="selecionar" traco="2" class="size-4" /><span data-rotulo-modo-selecao>Selecionar</span>
                        </button>
                    @endif
                </div>

                {{-- Painéis dos filtros (popover). --}}
                @foreach ($filtrosDaBarra as $filtro)
                    <x-painel-filtro-coluna :rotulo="$filtro['rotulo']" :coluna="$filtro['coluna']" :ordenacao="$ordenacao" :tipo="$filtro['tipo']"
                                            :chave="$filtro['chave']" :opcoes="$filtro['opcoes']" :filtros="$filtros" />
                @endforeach
            </div>

            @if ($podeFinalizarEmLote)
                {{-- Barra do modo de seleção. --}}
                <div class="flex flex-wrap items-center gap-3 border-b border-line bg-subtle px-3 py-2" data-barra-selecao hidden>
                    <span class="text-body text-ink-muted" data-contador-selecao aria-live="polite">Clique nas linhas para selecioná-las</span>
                    <button type="button" class="cursor-pointer text-label text-ink-muted hover:underline" data-limpar-selecao>Limpar seleção</button>
                    <button type="button" class="ds-botao ds-botao-primario ml-auto h-8" data-finalizar-selecionadas disabled>
                        <x-icone nome="concluir" traco="2" class="size-4" />Finalizar selecionadas
                    </button>
                </div>
            @endif

            {{-- Área rolável com cabeçalho fixo. --}}
            <div class="max-h-[calc(100dvh-15rem)] min-h-64 overflow-auto">
                <table class="ds-tabela" data-colunas-da-tabela="acompanhamento">
                    <thead>
                        <tr>
                            @if ($podeFinalizarEmLote)
                                <th class="coluna-selecao w-8">
                                    <input type="checkbox" class="caixa-selecao" data-selecionar-todas aria-label="Selecionar todas as demandas desta página">
                                </th>
                            @endif
                            <x-demanda.titulo-coluna data-coluna="id" class="w-16" coluna="id" rotulo="#" :ordenacao="$ordenacao" />
                            <x-demanda.titulo-coluna coluna="titulo" rotulo="Demanda" :ordenacao="$ordenacao" />
                            <x-demanda.titulo-coluna data-coluna="status" coluna="status" rotulo="Status" :ordenacao="$ordenacao" filtravel :chaves="['status']" :filtros="$filtros" />
                            <x-demanda.titulo-coluna data-coluna="tipo" coluna="tipo" rotulo="Tipo" :ordenacao="$ordenacao" filtravel :chaves="['tipo']" :filtros="$filtros" />
                            <x-demanda.titulo-coluna data-coluna="empresa" coluna="empresa" rotulo="Empresa" :ordenacao="$ordenacao" filtravel :chaves="['empresa_id']" :filtros="$filtros" />
                            <x-demanda.titulo-coluna data-coluna="modulo" coluna="modulo" rotulo="Módulo" :ordenacao="$ordenacao" filtravel :chaves="['modulo']" :filtros="$filtros" />
                            <x-demanda.titulo-coluna data-coluna="solicitante" coluna="solicitante" rotulo="Solicitante" :ordenacao="$ordenacao" />
                            <x-demanda.titulo-coluna data-coluna="responsavel" coluna="responsavel" rotulo="Responsável" :ordenacao="$ordenacao" filtravel :chaves="['responsavel_id']" :filtros="$filtros" />
                            <x-demanda.titulo-coluna data-coluna="prioridade" coluna="prioridade" rotulo="Prioridade" :ordenacao="$ordenacao" filtravel :chaves="['prioridade']" :filtros="$filtros" />
                            <x-demanda.titulo-coluna data-coluna="prazo" class="text-right" coluna="prazo" rotulo="Prazo" :ordenacao="$ordenacao" filtravel setas :chaves="['situacao_prazo']" :filtros="$filtros" />
                            <x-demanda.titulo-coluna data-coluna="criado_em" class="text-right" coluna="criado_em" rotulo="Criada em" :ordenacao="$ordenacao" filtravel :chaves="['data_inicial', 'data_final']" :filtros="$filtros" />
                            <th class="coluna-de-acoes w-10"><span class="sr-only">Ações</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($demandas as $demanda)
                            {{-- A linha inteira abre os detalhes, pelo clique ou pelo Enter (no modo de seleção, marca a linha). --}}
                            <tr tabindex="0" data-abrir-modal="{{ route('demandas.show', $demanda) }}" aria-label="Demanda #{{ $demanda->id }}: {{ $demanda->titulo }}">
                                @if ($podeFinalizarEmLote)
                                    <td class="coluna-selecao w-8 pr-0">
                                        <input type="checkbox" class="caixa-selecao" value="{{ $demanda->id }}" data-selecionar-linha
                                               aria-label="Selecionar a demanda {{ $demanda->titulo }}">
                                    </td>
                                @endif
                                <td data-coluna="id" class="font-mono text-id text-accent">#{{ $demanda->id }}</td>
                                <td><span class="block max-w-80 truncate font-medium" title="{{ $demanda->titulo }}">{{ $demanda->titulo }}</span></td>
                                <td data-coluna="status">
                                    @can('update', $demanda)
                                        <button type="button" class="ds-status-selecionavel" popovertarget="status-demanda-{{ $demanda->id }}"
                                                aria-label="Alterar status da demanda #{{ $demanda->id }}">
                                            <x-demanda.status :status="$demanda->status" />
                                            <x-icone nome="seta-baixo" traco="2" class="size-3 shrink-0 text-ink-subtle" />
                                        </button>
                                        <div popover id="status-demanda-{{ $demanda->id }}" class="ds ds-menu text-left" data-menu-flutuante>
                                            @foreach (App\Enums\StatusDemanda::cases() as $opcaoStatus)
                                                @if ($opcaoStatus !== $demanda->status)
                                                    <button type="button" class="ds-item-menu"
                                                            data-acao-remota
                                                            data-url="{{ route('demandas.alterar-status', $demanda) }}"
                                                            data-metodo="PATCH"
                                                            data-corpo='{"status":"{{ $opcaoStatus->value }}"}'>
                                                        <x-demanda.status :status="$opcaoStatus" />
                                                    </button>
                                                @endif
                                            @endforeach
                                        </div>
                                    @else
                                        <x-demanda.status :status="$demanda->status" />
                                    @endcan
                                </td>
                                <td data-coluna="tipo" class="text-ink-muted">{{ $demanda->tipo->rotulo() }}</td>
                                <td data-coluna="empresa"><span class="block max-w-48 truncate" title="{{ $demanda->empresa->nome }}">{{ $demanda->empresa->nome }}</span></td>
                                <td data-coluna="modulo">{{ $demanda->modulo ?? '—' }}</td>
                                <td data-coluna="solicitante"><span class="block max-w-40 truncate">{{ $demanda->solicitante ?? '—' }}</span></td>
                                <td data-coluna="responsavel">
                                    <span class="flex items-center gap-1.5">
                                        <x-demanda.avatar :nome="$demanda->responsavel->nome" class="size-5" />
                                        <span class="max-w-40 truncate">{{ $demanda->responsavel->nome }}</span>
                                    </span>
                                </td>
                                <td data-coluna="prioridade"><x-demanda.prioridade :prioridade="$demanda->prioridade" /></td>
                                <td data-coluna="prazo" class="text-right"><x-demanda.prazo :demanda="$demanda" formato="d/m/Y" /></td>
                                <td data-coluna="criado_em" class="text-right font-medium tabular-nums">{{ $demanda->criado_em->format('d/m/Y') }}</td>
                                <td class="coluna-de-acoes text-right">
                                    <button type="button" class="ds-botao-icone size-6" popovertarget="menu-demanda-{{ $demanda->id }}" aria-label="Ações da demanda #{{ $demanda->id }}">
                                        <x-icone nome="mais-opcoes" traco="2" class="size-4" />
                                    </button>
                                    <div popover id="menu-demanda-{{ $demanda->id }}" class="ds ds-menu text-left" data-menu-flutuante>
                                        <button type="button" class="ds-item-menu" data-abrir-modal="{{ route('demandas.show', $demanda) }}">
                                            <x-icone nome="olho" traco="2" class="size-4 text-ink-subtle" />Ver detalhes
                                        </button>
                                        @can('update', $demanda)
                                            <button type="button" class="ds-item-menu" data-abrir-modal="{{ route('demandas.edit', $demanda) }}">
                                                <x-icone nome="editar" traco="2" class="size-4 text-ink-subtle" />Editar
                                            </button>
                                        @endcan
                                        @can('delete', $demanda)
                                            <button type="button" class="ds-item-menu ds-item-menu-perigo"
                                                    data-acao-remota data-metodo="DELETE" data-url="{{ route('demandas.destroy', $demanda) }}"
                                                    data-confirmacao="Excluir a demanda &quot;{{ $demanda->titulo }}&quot;? O histórico de movimentações também será removido."
                                                    data-rotulo-confirmacao="Excluir definitivamente">
                                                <x-icone nome="lixeira" traco="2" class="size-4" />Excluir
                                            </button>
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="13" class="h-32 text-center text-ink-subtle">Nenhuma demanda encontrada.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="border-t border-line px-3 py-2">{{ $demandas->links() }}</div>
        </div>
    </div>
@endsection

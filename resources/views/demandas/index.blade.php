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

        // Filtros da barra: cada um tem o seu painel (popover), aberto pelo chip e pelo título da coluna, quando houver.
        $filtrosDaBarra = [
            ['coluna' => 'status', 'rotulo' => 'Status', 'tipo' => 'lista', 'chave' => 'status',
                'opcoes' => Illuminate\Support\Arr::except(App\Enums\StatusDemanda::opcoes(), App\Enums\StatusDemanda::Concluida->value)],
            ['coluna' => 'responsavel', 'rotulo' => 'Responsável', 'tipo' => 'lista', 'chave' => 'responsavel_id', 'opcoes' => $listaDeUsuarios],
            ['coluna' => 'prioridade', 'rotulo' => 'Prioridade', 'tipo' => 'lista', 'chave' => 'prioridade', 'opcoes' => App\Enums\PrioridadeDemanda::opcoes()],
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
            'id' => '#', 'modulo' => 'Módulo', 'solicitante' => 'Solicitante', 'responsavel' => 'Responsável',
            'prazo' => 'Prazo', 'prioridade' => 'Prioridade', 'status' => 'Status',
        ];
        $camposDaBusca = request()->except(['busca', 'page']);
    @endphp

    <div class="ds" @if ($podeFinalizarEmLote) data-selecao-em-lote data-url-finalizar="{{ route('demandas.finalizar-em-lote') }}" @endif>
        @if ($errors->any())
            <p class="mb-3 text-body text-danger" role="alert">Filtro inválido: {{ $errors->first() }}</p>
        @endif

        <div class="overflow-hidden rounded-card border border-line bg-surface">
            {{-- Barra de filtros --}}
            <div class="flex flex-wrap items-center gap-2 border-b border-line px-4 py-3">
                <form method="GET" action="{{ route('demandas.index') }}" role="search" class="relative w-65 max-w-full">
                    @foreach ($camposDaBusca as $nome => $valor)
                        @foreach ((array) $valor as $item)
                            @if (is_scalar($item))
                                <input type="hidden" name="{{ is_array($valor) ? $nome.'[]' : $nome }}" value="{{ $item }}">
                            @endif
                        @endforeach
                    @endforeach
                    <label for="busca" class="sr-only">Buscar demandas</label>
                    <x-icone nome="pesquisar" traco="2" class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-ink-subtle" />
                    <input id="busca" type="search" name="busca" value="{{ $filtros['busca'] ?? '' }}" maxlength="100" autocomplete="off"
                           placeholder="Buscar por título, descrição ou solicitante"
                           class="h-8 w-full rounded-botao border border-line-strong bg-surface pr-3 pl-9 text-body text-ink placeholder:text-ink-subtle">
                </form>

                @foreach ($filtrosDaBarra as $filtro)
                    @php $textoAtivo = $textoDoFiltroAtivo($filtro); @endphp
                    @if ($textoAtivo === null)
                        <button type="button" class="ds-chip-filtro" popovertarget="filtro-coluna-{{ $filtro['coluna'] }}" aria-label="Adicionar filtro de {{ mb_strtolower($filtro['rotulo']) }}">
                            <x-icone nome="mais" traco="2" class="size-3" />{{ $filtro['rotulo'] }}
                        </button>
                    @else
                        <span class="ds-chip-filtro-ativo">
                            <button type="button" class="h-full min-w-0 cursor-pointer truncate rounded-l-full pr-1 pl-3" popovertarget="filtro-coluna-{{ $filtro['coluna'] }}"
                                    title="{{ $textoAtivo }}" aria-label="Alterar filtro {{ $textoAtivo }}">{{ $textoAtivo }}</button>
                            <a href="{{ $urlSem($chavesDoFiltro($filtro)) }}" class="grid h-full place-items-center rounded-r-full pr-2.5 pl-1 hover:opacity-80"
                               aria-label="Remover filtro {{ $textoAtivo }}" title="Remover filtro">
                                <x-icone nome="fechar" traco="2" class="size-3" />
                            </a>
                        </span>
                    @endif
                @endforeach

                @if ($haFiltroAtivo)
                    <a href="{{ request()->url().(request()->hasAny(['ordenar', 'direcao', 'por_pagina']) ? '?'.http_build_query(request()->only(['ordenar', 'direcao', 'por_pagina'])) : '') }}"
                       class="text-label text-ink-muted hover:text-ink hover:underline">Limpar filtros</a>
                @endif

                <div class="ml-auto flex items-center gap-2">
                    <p class="text-caption text-ink-subtle max-lg:hidden">Clique no título de uma coluna para filtrar</p>
                    @if ($podeFinalizarEmLote)
                        {{-- Modo de seleção: mostra as caixas e faz o clique na linha selecionar, em vez de abrir o modal. --}}
                        <button type="button" class="ds-botao ds-botao-secundario h-8 px-3" data-alternar-modo-selecao aria-pressed="false">
                            <x-icone nome="selecionar" traco="2" class="size-4" /><span data-rotulo-modo-selecao>Selecionar</span>
                        </button>
                    @endif
                    @include('componentes.seletor-de-colunas', ['tabela' => 'acompanhamento', 'colunas' => $colunasEscolhiveis])
                </div>

                {{-- Painéis dos filtros (popover): abrem pelos chips acima e pelos títulos das colunas. --}}
                @foreach ($filtrosDaBarra as $filtro)
                    <x-painel-filtro-coluna :rotulo="$filtro['rotulo']" :coluna="$filtro['coluna']" :ordenacao="$ordenacao" :tipo="$filtro['tipo']"
                                            :chave="$filtro['chave']" :opcoes="$filtro['opcoes']" :filtros="$filtros" />
                @endforeach
            </div>

            @if ($podeFinalizarEmLote)
                {{-- Barra do modo de seleção. --}}
                <div class="flex flex-wrap items-center gap-3 border-b border-line bg-subtle px-4 py-2.5" data-barra-selecao hidden>
                    <span class="text-body text-ink-muted" data-contador-selecao aria-live="polite">Clique nas linhas para selecioná-las</span>
                    <button type="button" class="cursor-pointer text-label text-ink-muted hover:underline" data-limpar-selecao>Limpar seleção</button>
                    <button type="button" class="ds-botao ds-botao-primario ml-auto" data-finalizar-selecionadas disabled>
                        <x-icone nome="concluir" traco="2" class="size-4" />Finalizar selecionadas
                    </button>
                </div>
            @endif

            <div class="overflow-x-auto">
                <table class="ds-tabela" data-colunas-da-tabela="acompanhamento">
                    <thead>
                        <tr>
                            @if ($podeFinalizarEmLote)
                                <th class="coluna-selecao w-10">
                                    <input type="checkbox" class="caixa-selecao" data-selecionar-todas aria-label="Selecionar todas as demandas desta página">
                                </th>
                            @endif
                            <x-demanda.titulo-coluna data-coluna="id" class="w-16" coluna="id" rotulo="#" :ordenacao="$ordenacao" />
                            <x-demanda.titulo-coluna coluna="titulo" rotulo="Demanda" :ordenacao="$ordenacao" />
                            <x-demanda.titulo-coluna data-coluna="modulo" coluna="modulo" rotulo="Módulo" :ordenacao="$ordenacao" filtravel :chaves="['modulo']" :filtros="$filtros" />
                            <x-demanda.titulo-coluna data-coluna="solicitante" coluna="solicitante" rotulo="Solicitante" :ordenacao="$ordenacao" />
                            <x-demanda.titulo-coluna data-coluna="responsavel" coluna="responsavel" rotulo="Responsável" :ordenacao="$ordenacao" filtravel :chaves="['responsavel_id']" :filtros="$filtros" />
                            <x-demanda.titulo-coluna data-coluna="prazo" coluna="prazo" rotulo="Prazo" :ordenacao="$ordenacao" filtravel setas :chaves="['situacao_prazo']" :filtros="$filtros" />
                            <x-demanda.titulo-coluna data-coluna="prioridade" coluna="prioridade" rotulo="Prioridade" :ordenacao="$ordenacao" filtravel :chaves="['prioridade']" :filtros="$filtros" />
                            <x-demanda.titulo-coluna data-coluna="status" coluna="status" rotulo="Status" :ordenacao="$ordenacao" filtravel :chaves="['status']" :filtros="$filtros" />
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($demandas as $demanda)
                            {{-- A linha inteira abre os detalhes, pelo clique ou pelo Enter (no modo de seleção, marca a linha). --}}
                            <tr tabindex="0" data-abrir-modal="{{ route('demandas.show', $demanda) }}" aria-label="Demanda #{{ $demanda->id }}: {{ $demanda->titulo }}">
                                @if ($podeFinalizarEmLote)
                                    <td class="coluna-selecao w-10 pr-0">
                                        <input type="checkbox" class="caixa-selecao" value="{{ $demanda->id }}" data-selecionar-linha
                                               aria-label="Selecionar a demanda {{ $demanda->titulo }}">
                                    </td>
                                @endif
                                <td data-coluna="id" class="font-mono text-id text-ink-subtle">#{{ $demanda->id }}</td>
                                <td>
                                    <span class="block max-w-70 truncate text-body-strong" title="{{ $demanda->titulo }}">{{ $demanda->titulo }}</span>
                                    <span class="block max-w-70 truncate text-caption text-ink-subtle">{{ $demanda->tipo->rotulo() }} · {{ $demanda->empresa->nome }}</span>
                                </td>
                                <td data-coluna="modulo">
                                    @if ($demanda->modulo)
                                        <span class="ds-chip max-w-40 border border-line text-ink-muted">
                                            <x-icone nome="pacote" traco="2" class="size-3 text-ink-subtle" /><span class="truncate">{{ $demanda->modulo }}</span>
                                        </span>
                                    @else
                                        <span class="text-ink-subtle">—</span>
                                    @endif
                                </td>
                                <td data-coluna="solicitante">
                                    @if ($demanda->solicitante)
                                        <span class="flex items-center gap-2">
                                            <x-demanda.avatar :nome="$demanda->solicitante" variante="suave" class="size-6" />
                                            <span class="max-w-36 truncate">{{ $demanda->solicitante }}</span>
                                        </span>
                                    @else
                                        <span class="text-ink-subtle">—</span>
                                    @endif
                                </td>
                                <td data-coluna="responsavel">
                                    <span class="flex items-center gap-2">
                                        <x-demanda.avatar :nome="$demanda->responsavel->nome" class="size-6" />
                                        <span class="max-w-36 truncate">{{ $demanda->responsavel->nome }}</span>
                                    </span>
                                </td>
                                <td data-coluna="prazo"><x-demanda.prazo :demanda="$demanda" /></td>
                                <td data-coluna="prioridade"><x-demanda.prioridade :prioridade="$demanda->prioridade" /></td>
                                <td data-coluna="status"><x-demanda.status :status="$demanda->status" /></td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="py-10 text-center text-ink-subtle">Nenhuma demanda encontrada.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{ $demandas->links('demandas.partes.paginacao') }}
        </div>
    </div>
@endsection

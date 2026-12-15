@extends('layouts.app')

@section('titulo', 'Dashboard')
@section('subtitulo', ucfirst(today()->locale('pt_BR')->translatedFormat('l, j \d\e F \d\e Y')))

@section('acoes')
    @can('create', App\Models\Demanda::class)
        <button type="button" class="botao botao-primario" data-abrir-modal="{{ route('demandas.create') }}">Nova demanda</button>
    @endcan
@endsection

@section('conteudo')
    @include('componentes.filtros', ['acao' => route('dashboard')])

    {{-- Indicadores recentes: o que entrou, o que saiu e em quanto tempo. --}}
    @php
        $periodo = $periodoRecente;
        $formatarDias = fn (?float $dias) => $dias === null ? '—' : number_format($dias, 1, ',', '.');
        $indicadoresRecentes = [
            ['Em aberto', $periodo['emAberto'], 'todas as não concluídas'],
            ['Entregues', $periodo['entregues'], 'nos últimos '.$periodo['dias'].' dias'],
            ['Tempo médio de entrega', $formatarDias($periodo['mediaDeDiasAteAEntrega']), $periodo['mediaDeDiasAteAEntrega'] === null ? 'nenhuma entrega no período' : 'dias, da abertura à entrega'],
            ['Resolvidas', $periodo['percentualResolvido'] === null ? '—' : $periodo['percentualResolvido'].'%', $periodo['resolvidasDasAbertas'].' de '.$periodo['abertas'].' recebidas no período'],
        ];
    @endphp

    <section class="mt-6" aria-labelledby="titulo-periodo-recente">
        <h2 id="titulo-periodo-recente" class="mb-2 text-xs font-medium text-slate-500">Situação atual · Últimos {{ $periodo['dias'] }} dias</h2>
        <dl class="grid grid-cols-2 gap-4 lg:grid-cols-4">
            @foreach ($indicadoresRecentes as [$rotulo, $valor, $legenda])
                <div class="cartao-painel px-4 py-3">
                    <dt class="text-xs text-slate-500">{{ $rotulo }}</dt>
                    <dd class="mt-0.5 text-2xl font-semibold tabular-nums">{{ $valor }}</dd>
                    <dd class="mt-0.5 text-xs text-slate-500">{{ $legenda }}</dd>
                </div>
            @endforeach
        </dl>
    </section>

    <div class="mt-6 grid gap-4 lg:grid-cols-2">
        <x-graficos.cartao class="lg:col-span-2" titulo="Abertas x Encerradas por mês"
                           descricao="Últimos {{ $evolucaoMensal->count() }} meses, com os filtros atuais.">
            <x-slot:legenda>
                <ul class="flex flex-wrap gap-x-4 gap-y-1 text-xs text-slate-600">
                    <li class="flex items-center gap-1.5"><span class="size-2.5 rounded-sm bg-serie-abertas" aria-hidden="true"></span>Abertas</li>
                    <li class="flex items-center gap-1.5"><span class="size-2.5 rounded-sm bg-serie-encerradas" aria-hidden="true"></span>Encerradas</li>
                    <li class="flex items-center gap-1.5"><span class="font-medium text-slate-700">%</span>Encerradas ÷ Abertas (abaixo de cada mês)</li>
                </ul>
            </x-slot:legenda>

            <x-graficos.abertas-e-encerradas-por-mes :meses="$evolucaoMensal" />

            <p class="mt-3 text-xs text-slate-500">
                Encerrada conta no mês da entrega, não no mês em que foi aberta. Acima de 100%, a equipe encerrou mais do que recebeu.
            </p>

            <x-slot:tabela>
                <table class="tabela-padrao text-xs">
                    <thead><tr><th>Mês</th><th class="text-right">Abertas</th><th class="text-right">Encerradas</th><th class="text-right">Encerradas ÷ Abertas</th></tr></thead>
                    <tbody>
                        @foreach ($evolucaoMensal as $mes)
                            <tr>
                                <td>{{ ucfirst($mes['inicio']->locale('pt_BR')->translatedFormat('F/Y')) }}</td>
                                <td class="text-right tabular-nums">{{ $mes['abertas'] }}</td>
                                <td class="text-right tabular-nums">{{ $mes['encerradas'] }}</td>
                                <td class="text-right tabular-nums">{{ $mes['percentualEncerrado'] === null ? '—' : $mes['percentualEncerrado'].'%' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </x-slot:tabela>
        </x-graficos.cartao>

        @php
            $rankings = [
                ['Módulos mais solicitados', 'Demandas por módulo e empresa, com os filtros atuais.', $modulosMaisSolicitados, 'Nenhuma demanda com módulo informado.', 'Módulo'],
                ['Quem mais solicita', 'Solicitante informado nas demandas, com os filtros atuais.', $quemMaisSolicita, 'Nenhuma demanda com solicitante informado.', 'Solicitante'],
            ];
        @endphp
        @foreach ($rankings as [$tituloDoRanking, $descricaoDoRanking, $ranking, $vazio, $rotuloDaColuna])
            <x-graficos.cartao :titulo="$tituloDoRanking" :descricao="$descricaoDoRanking">
                <x-graficos.ranking :ranking="$ranking" :vazio="$vazio" />

                @if ($ranking['itens']->isNotEmpty())
                    <x-slot:tabela>
                        <table class="tabela-padrao text-xs">
                            <thead><tr><th>{{ $rotuloDaColuna }}</th><th class="text-right">Solicitações</th><th class="text-right">Participação</th></tr></thead>
                            <tbody>
                                @foreach ($ranking['itens'] as $item)
                                    <tr>
                                        <td>{{ $item['nome'] }}@if ($item['detalhe'] !== '') <span class="text-slate-500">· {{ $item['detalhe'] }}</span>@endif</td>
                                        <td class="text-right tabular-nums">{{ $item['total'] }}</td>
                                        <td class="text-right tabular-nums">{{ number_format($item['percentual'], 1, ',', '.') }}%</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </x-slot:tabela>
                @endif
            </x-graficos.cartao>
        @endforeach
    </div>

    @if ($totalDeAtrasadas > 0)
        <section class="cartao-painel mt-6 border-red-300" aria-labelledby="titulo-atrasadas">
            <div class="flex flex-wrap items-center justify-between gap-2 px-4 pt-5 pb-3 sm:px-6">
                <h2 id="titulo-atrasadas" class="text-sm font-semibold tracking-wide text-red-800 uppercase">
                    Atrasadas · {{ $totalDeAtrasadas }} {{ $totalDeAtrasadas === 1 ? 'demanda' : 'demandas' }}
                </h2>
                <p class="text-sm text-slate-600">Prazo vencido e ainda não concluídas, das mais antigas para as mais recentes.</p>
            </div>
            <ul class="divide-y divide-slate-100 border-t border-slate-100">
                @foreach ($demandasAtrasadas as $demanda)
                    <li>
                        <button type="button" data-abrir-modal="{{ route('demandas.show', $demanda) }}"
                                class="flex w-full cursor-pointer flex-wrap items-center gap-x-4 gap-y-1 px-4 py-3 text-left hover:bg-slate-50 sm:px-6">
                            <span class="w-full min-w-0 truncate text-sm font-medium sm:w-auto sm:flex-1">{{ $demanda->titulo }}</span>
                            <span class="text-xs text-slate-500">{{ $demanda->empresa->nome }} · {{ $demanda->responsavel->nome }}</span>
                            <x-selo-prioridade :prioridade="$demanda->prioridade" />
                            <x-prazo :demanda="$demanda" />
                        </button>
                    </li>
                @endforeach
            </ul>
            @if ($totalDeAtrasadas > $demandasAtrasadas->count())
                <p class="border-t border-slate-100 px-4 py-3 text-sm text-slate-600 sm:px-6">
                    Mostrando as {{ $demandasAtrasadas->count() }} mais antigas.
                    <a href="{{ route('demandas.index', [...$filtrosMantidos, 'situacao_prazo' => ['atrasadas']]) }}" class="text-slate-800 hover:underline">Ver todas</a>
                </p>
            @endif
        </section>
    @endif
@endsection

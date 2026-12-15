@extends('layouts.app')

@section('titulo', 'Acompanhamento')
@section('subtitulo')
    @php $totalNoQuadro = $demandasPorStatus->sum(fn ($grupo) => $grupo->count()); @endphp
    {{ $totalNoQuadro }} {{ $totalNoQuadro === 1 ? 'demanda' : 'demandas' }}{{ $filtros !== [] ? ' com estes filtros' : '' }} · arraste os cartões para mudar o status
@endsection

@section('acoes')
    @include('componentes.alternador-de-visualizacao')
    @can('create', App\Models\Demanda::class)
        <button type="button" class="botao botao-primario" data-abrir-modal="{{ route('demandas.create') }}">Nova demanda</button>
    @endcan
@endsection

@section('conteudo')
    @include('componentes.filtros', ['acao' => route('demandas.kanban')])

    {{-- Uma coluna por status, lado a lado no computador e empilhadas no celular. --}}
    <div class="relative mt-4 overflow-x-auto pb-2" data-quadro-kanban>
        <ol class="flex flex-col gap-3 sm:flex-row sm:items-start" aria-label="Colunas do quadro">
            @foreach ($statusExibidos as $status)
                @php $demandasDaColuna = $demandasPorStatus->get($status->value, collect()); @endphp

                <li class="flex min-w-0 flex-col rounded-xl border border-slate-200 bg-slate-50 sm:w-72 sm:shrink-0" data-coluna-kanban>
                    <h2 class="flex items-center gap-2 px-3 py-2.5 text-sm font-semibold text-slate-800">
                        <span class="size-2 rounded-full {{ $status->corDoMarcador() }}" aria-hidden="true"></span>
                        <span class="truncate">{{ $status->rotulo() }}</span>
                        <span class="ml-auto rounded-full bg-white px-2 py-0.5 text-xs font-medium text-slate-600 tabular-nums" data-contador-coluna>{{ $demandasDaColuna->count() }}</span>
                    </h2>
                    <ul class="min-h-16 space-y-2 px-2 pb-2" data-lista-kanban data-status="{{ $status->value }}" aria-label="Demandas em {{ $status->rotulo() }}">
                        @foreach ($demandasDaColuna as $demanda)
                            @include('demandas.partes.cartao')
                        @endforeach
                    </ul>
                    <p @class(['px-3 pb-3 text-xs text-slate-500', 'hidden' => $demandasDaColuna->isNotEmpty()]) data-coluna-vazia>Nenhuma demanda.</p>

                    @if ($status->estaConcluida() && $demandasDaColuna->count() >= config('taskflow.limite_concluidas_kanban'))
                        <p class="px-3 pb-1 text-xs text-slate-500">Mostrando as {{ config('taskflow.limite_concluidas_kanban') }} mais recentes.</p>
                    @endif
                    @if ($status->estaConcluida())
                        <a href="{{ route('demandas.historico', Illuminate\Support\Arr::except($filtros, ['status', 'conclusao', 'situacao_prazo'])) }}" class="px-3 pb-3 text-xs text-slate-600 hover:underline">
                            Ver todas no Histórico
                        </a>
                    @endif
                </li>
            @endforeach
        </ol>
    </div>
@endsection

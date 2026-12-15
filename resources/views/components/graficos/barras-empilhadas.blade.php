{{--
    Barras horizontais empilhadas por status, uma por grupo (empresa ou responsável),
    todas na mesma escala. O total fica na ponta da barra; os status, na dica e na tabela.
    $grupos: coleção de ['nome' => string, 'totaisPorStatus' => array, 'total' => int].
--}}
@props(['grupos'])

@php $maiorTotal = max(1, (int) $grupos->max('total')); @endphp

@if ($grupos->sum('total') === 0)
    <p class="py-6 text-center text-sm text-slate-500">Nenhuma demanda com estes filtros.</p>
@else
    <ul class="space-y-2.5">
        @foreach ($grupos as $grupo)
            <li class="grid grid-cols-1 gap-1 sm:grid-cols-[9rem_1fr] sm:items-center sm:gap-3">
                <span class="truncate text-xs text-slate-700" title="{{ $grupo['nome'] }}">{{ $grupo['nome'] }}</span>
                <div class="flex items-center gap-2">
                    {{-- Comprimento proporcional ao maior total; cada status ocupa a sua fração. --}}
                    <div class="flex h-4 gap-0.5" style="width: {{ $grupo['total'] * 100 / $maiorTotal }}%">
                        @foreach (App\Enums\StatusDemanda::cases() as $status)
                            @php $quantidade = $grupo['totaisPorStatus'][$status->value]; @endphp
                            @if ($quantidade > 0)
                                <div class="h-full transition-[filter] last:rounded-r hover:brightness-110 focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-slate-700 {{ $status->corDoMarcador() }}"
                                     style="flex: {{ $quantidade }} 1 0%" tabindex="0"
                                     aria-label="{{ $grupo['nome'] }}, {{ $status->rotulo() }}: {{ $quantidade }}"
                                     data-dica-titulo="{{ $grupo['nome'] }}"
                                     data-dica-itens='@json([['valor' => (string) $quantidade, 'rotulo' => $status->rotulo(), 'cor' => $status->corDoMarcador()]])'></div>
                            @endif
                        @endforeach
                    </div>
                    <span class="shrink-0 text-xs font-medium text-slate-900 tabular-nums">{{ $grupo['total'] }}</span>
                </div>
            </li>
        @endforeach
    </ul>
@endif

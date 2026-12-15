{{--
    Ranking em barras horizontais (uma série, uma cor): nome, detalhe opcional, barra
    proporcional ao maior valor e o valor com a participação no total.
    Parâmetros: $ranking (itens, total, demais), $vazio (mensagem sem dados), $unidade (rótulo da dica).
--}}
@props(['ranking', 'vazio', 'unidade' => 'Solicitações'])

@php
    $maiorValor = max(1, (int) $ranking['itens']->max('total'));
    $formatarPercentual = fn (float $percentual) => number_format($percentual, 1, ',', '.').'%';
@endphp

@if ($ranking['itens']->isEmpty())
    <p class="py-6 text-center text-sm text-slate-500">{{ $vazio }}</p>
@else
    <ol class="space-y-2.5">
        @foreach ($ranking['itens'] as $item)
            <li class="grid grid-cols-[minmax(0,1fr)_auto] items-center gap-x-3 gap-y-1 rounded-md focus-visible:outline-2 focus-visible:outline-slate-700 sm:grid-cols-[10rem_minmax(0,1fr)_auto]"
                tabindex="0"
                data-dica-titulo="{{ $item['nome'] }}{{ $item['detalhe'] !== '' ? ' · '.$item['detalhe'] : '' }}"
                data-dica-itens='@json([['valor' => $item['total'].' ('.$formatarPercentual($item['percentual']).')', 'rotulo' => $unidade, 'cor' => 'bg-serie-abertas']])'>
                <div class="min-w-0 leading-tight max-sm:col-span-2">
                    <p class="truncate text-sm text-slate-900" title="{{ $item['nome'] }}">{{ $item['nome'] }}</p>
                    @if ($item['detalhe'] !== '')
                        <p class="truncate text-xs text-slate-500" title="{{ $item['detalhe'] }}">{{ $item['detalhe'] }}</p>
                    @endif
                </div>
                <div class="h-2.5 rounded-full bg-slate-100" aria-hidden="true">
                    <div class="h-full rounded-r-[4px] rounded-l-full bg-serie-abertas" style="width: {{ $item['total'] * 100 / $maiorValor }}%"></div>
                </div>
                <p class="w-24 text-right text-xs whitespace-nowrap text-slate-600 tabular-nums">
                    <span class="font-semibold text-slate-900">{{ $item['total'] }}</span> · {{ $formatarPercentual($item['percentual']) }}
                </p>
            </li>
        @endforeach
    </ol>
    @if ($ranking['demais'] > 0)
        <p class="mt-3 text-xs text-slate-500">E mais {{ $ranking['demais'] }} fora do ranking. Percentuais sobre o total de {{ $ranking['total'] }}.</p>
    @else
        <p class="mt-3 text-xs text-slate-500">Percentuais sobre o total de {{ $ranking['total'] }}.</p>
    @endif
@endif

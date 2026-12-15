{{--
    Barra segmentada alta: um total dividido pelos status. Cada parte mostra a sua
    porcentagem quando cabe; nome e quantidade ficam na legenda, na dica e na tabela.
--}}
@props(['totaisPorStatus'])

@php
    $total = array_sum($totaisPorStatus);
    $porcentagem = fn (int $quantidade) => $total > 0 ? (int) round($quantidade * 100 / $total) : 0;
    $descricaoAcessivel = collect(App\Enums\StatusDemanda::cases())
        ->map(fn ($status) => $status->rotulo().': '.$totaisPorStatus[$status->value].' ('.$porcentagem($totaisPorStatus[$status->value]).'%)')
        ->implode('; ');
@endphp

@if ($total === 0)
    <p class="py-6 text-center text-sm text-slate-500">Nenhuma demanda com estes filtros.</p>
@else
    <div class="flex h-7 gap-0.5" role="img" aria-label="Distribuição por status. {{ $descricaoAcessivel }}">
        @foreach (App\Enums\StatusDemanda::cases() as $status)
            @php $quantidade = $totaisPorStatus[$status->value]; @endphp
            @if ($quantidade > 0)
                <div class="flex min-w-0 items-center rounded px-2 text-xs font-medium transition-[filter] hover:brightness-110 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-slate-700 {{ $status->corDoMarcador() }} {{ $status->corDoTextoSobreACor() }}"
                     style="flex: {{ $quantidade }} 1 0%" tabindex="0"
                     data-dica-titulo="{{ $status->rotulo() }}"
                     data-dica-itens='@json([['valor' => $quantidade.' '.($quantidade === 1 ? 'demanda' : 'demandas'), 'rotulo' => $porcentagem($quantidade).'% do total', 'cor' => $status->corDoMarcador()]])'>
                    {{-- A porcentagem só aparece dentro da parte quando cabe (o JS confere a largura real). --}}
                    @if ($porcentagem($quantidade) >= 8)
                        <span class="whitespace-nowrap" data-rotulo-interno>{{ $porcentagem($quantidade) }}%</span>
                    @endif
                </div>
            @endif
        @endforeach
    </div>
@endif

{{--
    Barras agrupadas por mês: abertas (azul) e encerradas (verde), no mesmo eixo (mesma unidade).
    A razão encerradas ÷ abertas tem outra unidade (%), então não ganha um segundo eixo:
    aparece como número abaixo de cada mês, na dica e na visão em tabela.
    Cada mês é uma coluna de foco (mouse ou teclado) com a dica dos três valores.
--}}
@props(['meses'])

@php
    $series = [
        ['chave' => 'abertas', 'rotulo' => 'Abertas', 'cor' => 'bg-serie-abertas'],
        ['chave' => 'encerradas', 'rotulo' => 'Encerradas', 'cor' => 'bg-serie-encerradas'],
    ];

    // Eixo com valores redondos: o topo é o próximo múltiplo de 1, 2 ou 5 × 10ⁿ acima do maior valor.
    $maiorValor = max(1, (int) $meses->max(fn ($mes) => max($mes['abertas'], $mes['encerradas'])));
    $passo = collect([1, 2, 5, 10, 20, 50, 100, 200, 500, 1000, 2000, 5000])->first(fn ($candidato) => $candidato * 4 >= $maiorValor) ?? 10000;
    $topoDoEixo = $passo * (int) ceil($maiorValor / $passo);
    $marcasDoEixo = range(0, $topoDoEixo, $passo);
    $alturaPercentual = fn (int $valor) => $valor * 100 / $topoDoEixo;

    $quantidade = $meses->count();
    $rotuloDoMes = fn ($inicio) => ucfirst($inicio->locale('pt_BR')->translatedFormat('M/y'));
    $textoDoPercentual = fn ($mes) => $mes['percentualEncerrado'] === null ? '—' : $mes['percentualEncerrado'].'%';
    $itensDaDica = fn ($mes) => [
        ['valor' => (string) $mes['abertas'], 'rotulo' => 'Abertas', 'cor' => 'bg-serie-abertas'],
        ['valor' => (string) $mes['encerradas'], 'rotulo' => 'Encerradas', 'cor' => 'bg-serie-encerradas'],
        ['valor' => $textoDoPercentual($mes), 'rotulo' => 'Encerradas ÷ Abertas', 'cor' => 'bg-slate-400'],
    ];
@endphp

<div class="flex gap-2">
    {{-- Eixo Y --}}
    <div class="relative h-52 w-7 shrink-0 text-right text-[11px] text-slate-500 tabular-nums" aria-hidden="true">
        @foreach ($marcasDoEixo as $marca)
            <span class="absolute right-0 translate-y-1/2" style="bottom: {{ $alturaPercentual($marca) }}%">{{ $marca }}</span>
        @endforeach
    </div>

    <div class="min-w-0 flex-1">
        <div class="relative h-52" role="img"
             aria-label="Demandas abertas e encerradas por mês nos últimos {{ $quantidade }} meses. Os valores estão na visão em tabela.">
            {{-- Grade discreta; a linha de zero é a base das barras. --}}
            @foreach ($marcasDoEixo as $marca)
                <div @class(['absolute inset-x-0 h-px', 'bg-slate-300' => $marca === 0, 'bg-slate-100' => $marca !== 0])
                     style="bottom: {{ $alturaPercentual($marca) }}%" aria-hidden="true"></div>
            @endforeach

            <div class="absolute inset-0 flex">
                @foreach ($meses as $mes)
                    <div class="group/mes relative flex h-full flex-1 items-end justify-center gap-0.5 rounded-t-md px-[12%] hover:bg-slate-100/60 focus-visible:bg-slate-100/60 focus-visible:outline-none"
                         tabindex="0"
                         aria-label="{{ $rotuloDoMes($mes['inicio']) }}: {{ $mes['abertas'] }} abertas, {{ $mes['encerradas'] }} encerradas, encerradas sobre abertas {{ $textoDoPercentual($mes) }}"
                         data-dica-titulo="{{ $rotuloDoMes($mes['inicio']) }}"
                         data-dica-itens='@json($itensDaDica($mes))'>
                        @foreach ($series as $serie)
                            <span class="block w-full max-w-5 rounded-t-[4px] {{ $serie['cor'] }}"
                                  style="height: {{ $alturaPercentual($mes[$serie['chave']]) }}%" aria-hidden="true"></span>
                        @endforeach
                    </div>
                @endforeach
            </div>
        </div>

        {{-- Eixo X (no celular, um mês sim, outro não) e a razão encerradas ÷ abertas de cada mês. --}}
        <div class="mt-1.5 flex text-[11px] text-slate-500" aria-hidden="true">
            @foreach ($meses as $mes)
                <span @class(['flex-1 text-center', 'max-sm:invisible' => ($quantidade - 1 - $loop->index) % 2 === 1])>{{ $rotuloDoMes($mes['inicio']) }}</span>
            @endforeach
        </div>
        <div class="mt-0.5 flex text-[11px] font-medium text-slate-700 tabular-nums" aria-hidden="true">
            @foreach ($meses as $mes)
                <span @class(['flex-1 text-center', 'max-sm:invisible' => ($quantidade - 1 - $loop->index) % 2 === 1])>{{ $textoDoPercentual($mes) }}</span>
            @endforeach
        </div>
    </div>
</div>

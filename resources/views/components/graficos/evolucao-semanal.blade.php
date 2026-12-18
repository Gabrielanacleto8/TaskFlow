{{--
    Linhas de demandas criadas e concluídas por semana, no mesmo eixo (mesma unidade).
    As linhas são SVG esticado ao contêiner (traço sem distorção); pontos, eixos e rótulos
    são HTML posicionado em porcentagem, para não deformar com a largura da tela.
    Cada semana é uma coluna de foco: passar o mouse ou o teclado mostra a guia e os valores.
--}}
@props(['semanas'])

@php
    $series = [
        ['chave' => 'criadas', 'rotulo' => 'Criadas', 'cor' => 'bg-serie-criadas', 'traco' => 'stroke-serie-criadas'],
        ['chave' => 'concluidas', 'rotulo' => 'Concluídas', 'cor' => 'bg-status-concluida', 'traco' => 'stroke-status-concluida'],
    ];

    // Eixo com valores redondos: o topo é o próximo múltiplo de 1, 2 ou 5 × 10ⁿ acima do maior valor.
    $maiorValor = max(1, (int) $semanas->max(fn ($semana) => max($semana['criadas'], $semana['concluidas'])));
    $passo = collect([1, 2, 5, 10, 20, 50, 100, 200, 500, 1000, 2000, 5000])->first(fn ($candidato) => $candidato * 4 >= $maiorValor) ?? 10000;
    $topoDoEixo = $passo * (int) ceil($maiorValor / $passo);
    $marcasDoEixo = range(0, $topoDoEixo, $passo);

    $quantidade = $semanas->count();
    $posicaoX = fn (int $indice) => ($indice + 0.5) * 100 / $quantidade;
    $posicaoY = fn (int $valor) => 100 - $valor * 100 / $topoDoEixo;
    $pontosDaLinha = fn (string $chave) => $semanas->values()
        ->map(fn ($semana, $indice) => round($posicaoX($indice), 3).','.round($posicaoY($semana[$chave]), 3))
        ->implode(' ');
@endphp

<div class="flex gap-2">
    {{-- Eixo Y --}}
    <div class="relative h-48 w-6 shrink-0 text-right text-[11px] text-ink-subtle tabular-nums" aria-hidden="true">
        @foreach ($marcasDoEixo as $marca)
            <span class="absolute right-0 -translate-y-1/2" style="top: {{ $posicaoY($marca) }}%">{{ $marca }}</span>
        @endforeach
    </div>

    <div class="min-w-0 flex-1">
        <div class="relative h-48" role="img"
             aria-label="Demandas criadas e concluídas por semana nas últimas {{ $quantidade }} semanas. Os valores estão na visão em tabela.">
            {{-- Linhas de grade (finas e discretas); a de zero é a linha de base. --}}
            @foreach ($marcasDoEixo as $marca)
                <div @class(['absolute inset-x-0 h-px', 'bg-line-strong' => $marca === 0, 'bg-subtle' => $marca !== 0])
                     style="top: {{ $posicaoY($marca) }}%"></div>
            @endforeach

            <svg class="absolute inset-0 size-full overflow-visible" viewBox="0 0 100 100" preserveAspectRatio="none" aria-hidden="true">
                @foreach ($series as $serie)
                    <polyline points="{{ $pontosDaLinha($serie['chave']) }}" fill="none" class="{{ $serie['traco'] }}"
                              stroke-width="2" stroke-linejoin="round" stroke-linecap="round" vector-effect="non-scaling-stroke" />
                @endforeach
            </svg>

            {{-- Ponto final de cada série (semana atual), com anel da cor do fundo. --}}
            @foreach ($series as $serie)
                <span class="absolute size-2 -translate-x-1/2 translate-y-1/2 rounded-full ring-2 ring-surface {{ $serie['cor'] }}"
                      style="left: {{ $posicaoX($quantidade - 1) }}%; bottom: {{ 100 - $posicaoY($semanas->last()[$serie['chave']]) }}%"
                      aria-hidden="true"></span>
            @endforeach

            {{-- Colunas de foco: área de toque da semana inteira, guia vertical e dica com as duas séries. --}}
            <div class="absolute inset-0 flex">
                @foreach ($semanas as $semana)
                    <div class="group/semana relative h-full flex-1 focus-visible:outline-none" tabindex="0"
                         aria-label="Semana de {{ $semana['inicio']->format('d/m') }}: {{ $semana['criadas'] }} criadas, {{ $semana['concluidas'] }} concluídas"
                         data-dica-titulo="Semana de {{ $semana['inicio']->format('d/m') }}"
                         data-dica-itens='@json(collect($series)->map(fn ($serie) => ['valor' => (string) $semana[$serie['chave']], 'rotulo' => $serie['rotulo'], 'cor' => $serie['cor']])->all())'>
                        <div class="absolute inset-y-0 left-1/2 w-px bg-line-strong opacity-0 group-hover/semana:opacity-100 group-focus-visible/semana:opacity-100"></div>
                        @foreach ($series as $serie)
                            <span class="absolute left-1/2 size-2 -translate-x-1/2 translate-y-1/2 rounded-full opacity-0 ring-2 ring-surface group-hover/semana:opacity-100 group-focus-visible/semana:opacity-100 {{ $serie['cor'] }}"
                                  style="bottom: {{ 100 - $posicaoY($semana[$serie['chave']]) }}%"></span>
                        @endforeach
                    </div>
                @endforeach
            </div>
        </div>

        {{-- Eixo X: início de cada semana (no celular, uma sim, outra não). --}}
        <div class="mt-1.5 flex text-[11px] text-ink-subtle tabular-nums" aria-hidden="true">
            @foreach ($semanas as $semana)
                <span @class(['flex-1 text-center', 'max-sm:invisible' => ($quantidade - 1 - $loop->index) % 2 === 1])>{{ $semana['inicio']->format('d/m') }}</span>
            @endforeach
        </div>
    </div>
</div>

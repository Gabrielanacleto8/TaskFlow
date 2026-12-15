{{--
    Prioridade: três barrinhas (alturas 4/7/10px), as ativas com opacidade 1 e as demais com .25, seguidas do texto.
    Baixa = 1, Média = 2, Alta = 3. Urgente (fora da especificação) = 3, na cor de perigo.
    $comFundo: pílula sobre bg-subtle (modal). $prefixo: "Prioridade média" em vez de "Média".
--}}
@props(['prioridade', 'comFundo' => false, 'prefixo' => false])

@php
    [$ativas, $cor] = match ($prioridade) {
        App\Enums\PrioridadeDemanda::Baixa => [1, 'text-prio-baixa'],
        App\Enums\PrioridadeDemanda::Media => [2, 'text-prio-media'],
        App\Enums\PrioridadeDemanda::Alta => [3, 'text-prio-alta'],
        App\Enums\PrioridadeDemanda::Urgente => [3, 'text-danger'],
    };
    $rotulo = $prefixo ? 'Prioridade '.mb_strtolower($prioridade->rotulo()) : $prioridade->rotulo();
@endphp

<span {{ $attributes->class(['inline-flex items-center gap-1.5 text-label whitespace-nowrap', $cor, 'h-6 rounded-full bg-subtle px-2.5' => $comFundo]) }}>
    <span class="flex items-end gap-0.5" aria-hidden="true">
        @foreach (['h-1', 'h-1.75', 'h-2.5'] as $indice => $altura)
            <span @class(['w-0.75 rounded-full bg-current', $altura, 'opacity-25' => $indice >= $ativas])></span>
        @endforeach
    </span>
    {{ $rotulo }}
</span>

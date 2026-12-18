{{-- Badge de status: compacto, com borda, ícone e rótulo (o status nunca depende só da cor). --}}
@props(['status'])

@php
    [$cores, $icone] = match ($status) {
        App\Enums\StatusDemanda::AFazer => ['bg-todo-subtle text-todo', 'circulo'],
        App\Enums\StatusDemanda::EmAndamento => ['bg-doing-subtle text-doing', 'relogio'],
        App\Enums\StatusDemanda::EmRevisao => ['bg-review-subtle text-review', 'olho'],
        App\Enums\StatusDemanda::Aguardando => ['bg-subtle text-ink-muted', 'pausa'],
        App\Enums\StatusDemanda::Concluida => ['bg-done-subtle text-done', 'concluir'],
    };
@endphp

<span {{ $attributes->class('ds-status '.$cores) }}><x-icone :nome="$icone" traco="2" class="size-3" />{{ $status->rotulo() }}</span>

{{-- Badge de status: pílula de 24px com ponto na cor do texto + rótulo (o status nunca depende só da cor). --}}
@props(['status'])

@php
    $cores = match ($status) {
        App\Enums\StatusDemanda::AFazer => 'bg-todo-subtle text-todo',
        App\Enums\StatusDemanda::EmAndamento => 'bg-doing-subtle text-doing',
        App\Enums\StatusDemanda::EmRevisao => 'bg-review-subtle text-review',
        App\Enums\StatusDemanda::Aguardando => 'bg-subtle text-ink-muted',
        App\Enums\StatusDemanda::Concluida => 'bg-done-subtle text-done',
    };
@endphp

<span {{ $attributes->class('ds-status '.$cores) }}>{{ $status->rotulo() }}</span>

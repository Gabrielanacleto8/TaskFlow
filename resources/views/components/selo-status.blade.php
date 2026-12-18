{{-- Selo neutro com marcador colorido: o status se lê pela cor do ponto, sem competir com a prioridade. --}}
@props(['status'])

<span {{ $attributes->class('selo border border-line bg-surface text-ink-muted') }}>
    <span class="size-1.5 rounded-full {{ $status->corDoMarcador() }}" aria-hidden="true"></span>{{ $status->rotulo() }}
</span>

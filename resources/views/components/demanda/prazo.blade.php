{{-- Prazo: vencido em danger ("10/12 · atrasada"), vazio em ink-subtle ("Sem prazo"), normal só a data. --}}
@props(['demanda', 'formato' => 'd/m'])

@if (! $demanda->prazo)
    <span {{ $attributes->class('text-ink-subtle') }}>Sem prazo</span>
@elseif ($demanda->estaAtrasada())
    <span {{ $attributes->class('font-medium whitespace-nowrap text-danger tabular-nums') }}>{{ $demanda->prazo->format($formato) }} · atrasada</span>
@else
    <span {{ $attributes->class('whitespace-nowrap tabular-nums') }}>{{ $demanda->prazo->format($formato) }}</span>
@endif

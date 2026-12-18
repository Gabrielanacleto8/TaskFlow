{{-- Prazo da demanda; quando vencido (e a demanda não está concluída), aparece em vermelho como "Venceu". --}}
@props(['demanda', 'formato' => 'd/m/Y'])

@if ($demanda->prazo)
    @if ($demanda->estaAtrasada())
        <span {{ $attributes->class('text-xs font-medium whitespace-nowrap text-danger tabular-nums') }} title="Prazo vencido">Venceu {{ $demanda->prazo->format($formato) }}</span>
    @else
        <span {{ $attributes->class('text-xs whitespace-nowrap text-ink-subtle tabular-nums') }}>Prazo {{ $demanda->prazo->format($formato) }}</span>
    @endif
@else
    <span {{ $attributes->class('text-xs text-ink-subtle') }}>Sem prazo</span>
@endif

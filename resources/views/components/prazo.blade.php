{{-- Prazo da demanda; quando vencido (e a demanda não está concluída), aparece em vermelho como "Venceu". --}}
@props(['demanda', 'formato' => 'd/m/Y'])

@if ($demanda->prazo)
    @if ($demanda->estaAtrasada())
        <span {{ $attributes->class('text-xs font-medium whitespace-nowrap text-red-700 tabular-nums') }} title="Prazo vencido">Venceu {{ $demanda->prazo->format($formato) }}</span>
    @else
        <span {{ $attributes->class('text-xs whitespace-nowrap text-slate-500 tabular-nums') }}>Prazo {{ $demanda->prazo->format($formato) }}</span>
    @endif
@else
    <span {{ $attributes->class('text-xs text-slate-400') }}>Sem prazo</span>
@endif

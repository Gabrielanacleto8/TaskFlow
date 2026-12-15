{{-- Tipo da demanda: selo neutro com ícone, para não competir com as cores de status e prioridade. --}}
@props(['tipo'])

<span {{ $attributes->class('selo border border-slate-200 bg-slate-50 text-slate-700') }}>
    <x-icone :nome="$tipo->icone()" class="size-3" />{{ $tipo->rotulo() }}
</span>

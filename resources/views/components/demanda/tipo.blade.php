{{-- Tipo da demanda: badge neutro (bg-subtle + ink-muted, raio 6) com ícone de 12px. --}}
@props(['tipo'])

<span {{ $attributes->class('ds-chip bg-subtle text-ink-muted') }}>
    <x-icone :nome="$tipo->icone()" traco="2" class="size-3" />{{ $tipo->rotulo() }}
</span>

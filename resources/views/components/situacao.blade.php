@props(['ativo'])

@if ($ativo)
    <span class="selo bg-emerald-100 text-emerald-800">Ativo</span>
@else
    <span class="selo bg-subtle text-ink-muted">Inativo</span>
@endif

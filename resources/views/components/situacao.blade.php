@props(['ativo'])

@if ($ativo)
    <span class="selo bg-emerald-100 text-emerald-800">Ativo</span>
@else
    <span class="selo bg-slate-100 text-slate-600">Inativo</span>
@endif

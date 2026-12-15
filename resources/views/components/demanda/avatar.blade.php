{{-- Avatar redondo com as iniciais. "solido" (primary) para o responsável; "suave" (bg-subtle) para o solicitante. --}}
@props(['nome', 'variante' => 'solido'])

@php
    $palavras = preg_split('/\s+/', trim($nome)) ?: [];
    $iniciais = mb_strtoupper(mb_substr($palavras[0] ?? '', 0, 1).(count($palavras) > 1 ? mb_substr(end($palavras), 0, 1) : ''));
@endphp

<span {{ $attributes->class([
    'inline-flex shrink-0 items-center justify-center rounded-full text-label leading-none',
    'bg-primary text-on-primary' => $variante === 'solido',
    'bg-subtle text-ink-muted ring-1 ring-line' => $variante === 'suave',
]) }} aria-hidden="true">{{ $iniciais }}</span>

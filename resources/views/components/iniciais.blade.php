{{-- Iniciais do nome (primeiro e último), como no avatar do projeto Clinic. --}}
@props(['nome'])

@php
    $palavras = preg_split('/\s+/', trim($nome)) ?: [];
    $iniciais = mb_strtoupper(mb_substr($palavras[0] ?? '', 0, 1).(count($palavras) > 1 ? mb_substr(end($palavras), 0, 1) : ''));
@endphp

<span {{ $attributes->class('flex shrink-0 items-center justify-center rounded-full bg-slate-200 font-semibold text-slate-700') }}
      title="{{ $nome }}" aria-hidden="true">{{ $iniciais }}</span>

@extends('layouts.app')

@section('classes_do_titulo', 'font-ui text-title-lg text-ink')
@section('classes_do_subtitulo', 'mt-1 font-ui text-caption text-ink-subtle')
@section('titulo', 'Revisões periódicas')
@section('subtitulo', 'Alertas não despublicam nada: indicam apenas que o conteúdo precisa ser conferido.')

@section('conteudo')
    @php
        $abas = ['vencida' => 'Vencidas', 'proxima' => 'Próximos '.$antecedencia.' dias', 'sem_responsavel' => 'Sem responsável'];
    @endphp
    <nav class="mb-4 flex gap-1 border-b border-line" aria-label="Situação da revisão">
        @foreach ($abas as $chave => $rotulo)
            <a href="{{ route('documentacao.revisoes', ['situacao' => $chave]) }}" @if ($situacao === $chave) aria-current="page" @endif
               class="-mb-px border-b-2 px-3 py-2 text-sm {{ $situacao === $chave ? 'border-primary font-semibold' : 'border-transparent text-ink-muted hover:text-ink' }}">{{ $rotulo }}</a>
        @endforeach
    </nav>
    <x-grade-de-dados :definicao="$grade" />
@endsection

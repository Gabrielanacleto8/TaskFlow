@extends('layouts.app')

@section('classes_do_titulo', 'font-ui text-title-lg text-ink')
@section('classes_do_subtitulo', 'mt-1 font-ui text-caption text-ink-subtle')
@section('titulo', 'Histórico')
@section('subtitulo')
    Demandas concluídas, das entregues mais recentemente para as mais antigas. Para reabrir, abra a demanda: ela volta ao Acompanhamento.
@endsection

@section('conteudo')
    <x-grade-de-dados :definicao="$grade" />
@endsection

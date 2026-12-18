@extends('layouts.app')

@php
    $tituloDaArea = $area ? (config("taskflow.documentacao.areas.{$area}.rotulo") ?? App\Http\Requests\Documentacao\FiltroDocumentoRequest::AREAS_PESSOAIS[$area]) : 'Documentos';
@endphp

@section('classes_do_titulo', 'font-ui text-title-lg text-ink')
@section('classes_do_subtitulo', 'mt-1 font-ui text-caption text-ink-subtle')
@section('titulo', $tituloDaArea)
@section('subtitulo', 'Leitores veem sempre a última versão publicada; o rascunho fica com quem escreve e aprova.')

@section('acoes')
    @can('create', App\Models\Documento::class)
        <button type="button" class="ds-botao ds-botao-primario" data-abrir-modal="{{ route('documentacao.documentos.create') }}">
            <x-icone nome="mais" traco="2" class="size-4" />Novo documento
        </button>
    @endcan
@endsection

@section('conteudo')
    @include('documentacao.partes.abas')
    <x-grade-de-dados :definicao="$grade" />
@endsection

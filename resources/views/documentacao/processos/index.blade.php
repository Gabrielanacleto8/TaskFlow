@extends('layouts.app')

@section('classes_do_titulo', 'font-ui text-title-lg text-ink')
@section('classes_do_subtitulo', 'mt-1 font-ui text-caption text-ink-subtle')
@section('titulo', 'Processos')
@section('subtitulo', 'Como a equipe trabalha: etapas, responsáveis, regras e documentos de apoio.')

@section('acoes')
    @can('create', App\Models\Processo::class)
        <a href="{{ route('documentacao.processos.create') }}" class="ds-botao ds-botao-primario"><x-icone nome="mais" traco="2" class="size-4" />Novo processo</a>
    @endcan
@endsection

@section('conteudo')
    <x-grade-de-dados :definicao="$grade" />
@endsection

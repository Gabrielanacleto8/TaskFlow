@extends('layouts.app')

@section('classes_do_titulo', 'font-ui text-title-lg text-ink')
@section('classes_do_subtitulo', 'mt-1 font-ui text-caption text-ink-subtle')
@section('titulo', 'Categorias de documentos')
@section('subtitulo', 'Categorias inativas continuam nos documentos existentes, mas não aparecem em novos cadastros.')

@section('acoes')
    @can('create', App\Models\CategoriaDocumento::class)
        <button type="button" class="ds-botao ds-botao-primario" data-abrir-modal="{{ route('documentacao.categorias.create') }}">Nova categoria</button>
    @endcan
@endsection

@section('conteudo')
    <x-grade-de-dados :definicao="$grade" />
@endsection

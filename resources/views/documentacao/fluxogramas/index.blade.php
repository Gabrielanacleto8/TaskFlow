@extends('layouts.app')

@section('classes_do_titulo', 'font-ui text-title-lg text-ink')
@section('classes_do_subtitulo', 'mt-1 font-ui text-caption text-ink-subtle')
@section('titulo', 'Fluxogramas')
@section('subtitulo', 'Diagramas de processos e procedimentos, ligados aos documentos.')

@section('acoes')
    @can('create', App\Models\Fluxograma::class)
        <button type="button" class="ds-botao ds-botao-primario" data-abrir-modal="{{ route('documentacao.fluxogramas.create') }}"><x-icone nome="mais" traco="2" class="size-4" />Novo fluxograma</button>
    @endcan
@endsection

@section('conteudo')
    <x-grade-de-dados :definicao="$grade" />
@endsection

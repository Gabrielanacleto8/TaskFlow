@extends('layouts.app')

@section('classes_do_titulo', 'font-ui text-title-lg text-ink')
@section('classes_do_subtitulo', 'mt-1 font-ui text-caption text-ink-subtle')
@section('titulo', 'Usuários')
@section('subtitulo', 'Usuários inativos não acessam o sistema nem recebem novas demandas.')

@section('acoes')
    @can('create', App\Models\Usuario::class)
        <button type="button" class="ds-botao ds-botao-primario" data-abrir-modal="{{ route('usuarios.create') }}">Novo usuário</button>
    @endcan
@endsection

@section('conteudo')
    <x-grade-de-dados :definicao="$grade" />
@endsection

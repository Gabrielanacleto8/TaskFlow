@extends('layouts.app')

@section('titulo', 'Registro de acessos do cofre')
@section('classes_do_titulo', 'font-ui text-title-lg text-ink')
@section('classes_do_subtitulo', 'mt-1 font-ui text-caption text-ink-subtle')
@section('subtitulo', 'Quem criou, editou, revelou, copiou ou excluiu credenciais de empresas. Credenciais privadas não aparecem aqui.')

@section('acoes')
    <div class="ds">
        <a href="{{ route('cofre.index') }}" class="ds-botao ds-botao-secundario"><x-icone nome="seta-esquerda" traco="2" class="size-4" />Voltar ao cofre</a>
    </div>
@endsection

@section('conteudo')
    <x-grade-de-dados :definicao="$grade" />
@endsection

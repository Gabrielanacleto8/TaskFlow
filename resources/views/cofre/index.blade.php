@extends('layouts.app')

@section('titulo', 'Cofre de senhas')
@section('classes_do_titulo', 'font-ui text-title-lg text-ink')
@section('classes_do_subtitulo', 'mt-1 font-ui text-caption text-ink-subtle')
@section('subtitulo')
    Logins, senhas e chaves guardados criptografados · cada segredo revelado ou copiado fica registrado
@endsection

@section('acoes')
    <div class="ds flex flex-wrap items-center gap-2">
        @can('verRegistroGeral', App\Models\Credencial::class)
            <a href="{{ route('cofre.registros') }}" class="ds-botao ds-botao-secundario"><x-icone nome="historico" traco="2" class="size-4" />Registro de acessos</a>
        @endcan
        @can('create', App\Models\Credencial::class)
            <button type="button" class="ds-botao ds-botao-primario" data-abrir-modal="{{ route('cofre.create') }}">
                <x-icone nome="mais" traco="2" class="size-4" />Nova credencial
            </button>
        @endcan
    </div>
@endsection

@section('conteudo')
    <x-grade-de-dados :definicao="$grade" />
@endsection

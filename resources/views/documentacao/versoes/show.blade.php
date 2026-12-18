@extends('layouts.app')

@section('titulo', $versao->titulo)
@section('subtitulo')
    Versão {{ $versao->numero }} de <a href="{{ route('documentacao.documentos.show', $documento) }}" class="underline">{{ $documento->titulo }}</a>
    · aprovada por {{ $versao->usuario?->nome ?? '—' }} em {{ $versao->criado_em?->format('d/m/Y H:i') }}
@endsection

@section('acoes')
    <a href="{{ route('documentacao.versoes.index', $documento) }}" class="botao botao-secundario"><x-icone nome="seta-esquerda" class="size-4" /> Versões</a>
    <a href="{{ route('documentacao.versoes.comparar', [$documento, 'de' => $versao->id]) }}" class="botao botao-secundario"><x-icone nome="comparar" class="size-4" /> Comparar</a>
@endsection

@section('conteudo')
    @if ($versao->id !== $documento->versao_publicada_id)
        <p class="mb-4 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">Esta é uma versão anterior. A versão atual pode ter conteúdo diferente.</p>
    @endif
    @if ($versao->resumo)<p class="mb-6 border-l-4 border-line-strong pl-4 text-ink-muted">{{ $versao->resumo }}</p>@endif
    {{-- HTML higienizado no servidor quando a versão foi criada. --}}
    <article class="conteudo-documento max-w-3xl">{!! $leitura['html'] !!}</article>
@endsection

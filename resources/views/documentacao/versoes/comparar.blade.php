@extends('layouts.app')

@section('titulo', 'Comparar versões')
@section('subtitulo')
    <a href="{{ route('documentacao.documentos.show', $documento) }}" class="underline">{{ $documento->titulo }}</a>
@endsection

@section('acoes')
    <a href="{{ route('documentacao.versoes.index', $documento) }}" class="botao botao-secundario"><x-icone nome="seta-esquerda" class="size-4" /> Versões</a>
@endsection

@section('conteudo')
    @php
        $opcoes = $versoes->mapWithKeys(fn ($v) => [(string) $v->id => 'Versão '.$v->numero.' — '.$v->criado_em?->format('d/m/Y')])->all();
        if ($podeVerRascunho) {
            $opcoes = ['rascunho' => 'Rascunho atual'] + $opcoes;
        }
    @endphp

    @if (! $de || ! $para)
        <p class="text-sm text-slate-500">É preciso ao menos duas versões (ou uma versão e o rascunho) para comparar.</p>
    @else
        <form method="GET" class="mb-4 flex flex-wrap items-end gap-3">
            <div>
                <label for="de" class="rotulo-formulario">De</label>
                <select id="de" name="de" class="campo-formulario" data-enviar-ao-alterar>
                    @foreach ($opcoes as $valor => $rotulo)<option value="{{ $valor }}" @selected($de['chave'] === (string) $valor)>{{ $rotulo }}</option>@endforeach
                </select>
            </div>
            <div>
                <label for="para" class="rotulo-formulario">Para</label>
                <select id="para" name="para" class="campo-formulario" data-enviar-ao-alterar>
                    @foreach ($opcoes as $valor => $rotulo)<option value="{{ $valor }}" @selected($para['chave'] === (string) $valor)>{{ $rotulo }}</option>@endforeach
                </select>
            </div>
            <noscript><button type="submit" class="botao botao-secundario">Comparar</button></noscript>
        </form>

        <div class="mb-3 flex flex-wrap gap-4 text-xs text-slate-600">
            <span class="flex items-center gap-1.5"><span class="rounded bg-emerald-100 px-1.5 text-emerald-900">texto</span> incluído em "{{ $para['rotulo'] }}"</span>
            <span class="flex items-center gap-1.5"><span class="rounded bg-red-100 px-1.5 text-red-900 line-through">texto</span> removido de "{{ $de['rotulo'] }}"</span>
            <span data-resumo-diferencas></span>
        </div>

        @if ($de['titulo'] !== $para['titulo'])
            <p class="mb-3 text-sm">Título: <del class="bg-red-100 text-red-900">{{ $de['titulo'] }}</del> → <ins class="bg-emerald-100 text-emerald-900 no-underline">{{ $para['titulo'] }}</ins></p>
        @endif

        <div class="cartao-painel max-w-4xl p-6 text-sm/7 whitespace-pre-wrap" data-comparacao-versoes aria-live="polite">Calculando diferenças…</div>
        <script type="application/json" data-textos-comparados>@json(['de' => $de['texto'], 'para' => $para['texto']])</script>
    @endif
@endsection

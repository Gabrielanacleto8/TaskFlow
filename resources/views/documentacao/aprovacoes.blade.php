@extends('layouts.app')

@section('titulo', 'Aprovações')
@section('subtitulo', 'Documentos aguardando a sua decisão e o andamento dos seus documentos no fluxo.')

@section('acoes')
    <a href="{{ route('documentacao.revisoes') }}" class="botao botao-secundario"><x-icone nome="calendario" class="size-4" /> Revisões periódicas</a>
@endsection

@section('conteudo')
    @php
        $grupos = [
            ['Aguardando a sua revisão', $paraRevisar, 'Nenhum documento aguardando revisão.'],
            ['Aguardando a sua aprovação', $paraAprovar, 'Nenhum documento aguardando aprovação.'],
            ['Seus documentos no fluxo', $meusEmAndamento, 'Nenhum documento seu em revisão, aguardando aprovação ou rejeitado.'],
        ];
    @endphp
    <div class="grid gap-6 xl:grid-cols-3">
        @foreach ($grupos as [$titulo, $documentos, $vazio])
            <section class="cartao-painel">
                <h2 class="border-b border-slate-200 px-4 py-3 text-sm font-semibold">{{ $titulo }} <span class="font-normal text-slate-500">({{ $documentos->count() }})</span></h2>
                <ul class="divide-y divide-slate-200">
                    @forelse ($documentos as $documento)
                        <li>
                            <a href="{{ route('documentacao.documentos.show', $documento) }}" class="block px-4 py-3 hover:bg-slate-50">
                                <span class="flex items-center justify-between gap-2">
                                    <span class="truncate font-medium">{{ $documento->titulo }}</span>
                                    <x-documentacao.selo-status :status="$documento->status" />
                                </span>
                                <span class="block text-xs text-slate-500">Autor: {{ $documento->autor->nome }} · desde {{ $documento->atualizado_em?->format('d/m/Y') }}</span>
                            </a>
                        </li>
                    @empty
                        <li class="px-4 py-8 text-center text-sm text-slate-500">{{ $vazio }}</li>
                    @endforelse
                </ul>
            </section>
        @endforeach
    </div>
@endsection

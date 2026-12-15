@extends('layouts.app')

@php
    $tituloDaArea = $area ? (config("taskflow.documentacao.areas.{$area}.rotulo") ?? App\Http\Requests\Documentacao\FiltroDocumentoRequest::AREAS_PESSOAIS[$area]) : 'Documentos';
@endphp

@section('titulo', $tituloDaArea)
@section('subtitulo', 'Leitores veem sempre a última versão publicada; o rascunho fica com quem escreve e aprova.')

@section('acoes')
    @can('create', App\Models\Documento::class)
        <button type="button" class="botao botao-primario" data-abrir-modal="{{ route('documentacao.documentos.create') }}">
            <x-icone nome="mais" class="size-4" /> Novo documento
        </button>
    @endcan
@endsection

@section('conteudo')
    @include('documentacao.partes.abas')
    @include('documentacao.partes.filtros', [
        'acao' => route('documentacao.documentos.index'),
        'camposPreservados' => array_filter(['area' => $area]),
    ])

    @php
        $parametrosDaOrdenacao = fn (string $coluna) => [...request()->except('page'), 'ordenar' => $coluna,
            'direcao' => $ordenacao['coluna'] === $coluna && $ordenacao['direcao'] === 'asc' ? 'desc' : 'asc'];
    @endphp

    <div class="cartao-painel overflow-hidden">
        <div class="overflow-x-auto">
            <table class="tabela-padrao tabela-empilhavel">
                <thead>
                    <tr>
                        @foreach (['titulo' => 'Título', 'tipo' => 'Tipo', 'categoria' => 'Categoria', 'status' => 'Status', 'responsavel' => 'Responsável', 'atualizado_em' => 'Atualizado', 'proxima_revisao_em' => 'Próxima revisão'] as $coluna => $rotulo)
                            <th @if ($ordenacao['coluna'] === $coluna) aria-sort="{{ $ordenacao['direcao'] === 'asc' ? 'ascending' : 'descending' }}" @endif>
                                <a href="{{ route('documentacao.documentos.index', $parametrosDaOrdenacao($coluna)) }}" class="inline-flex items-center gap-1 hover:underline">
                                    {{ $rotulo }}
                                    @if ($ordenacao['coluna'] === $coluna)<span aria-hidden="true">{{ $ordenacao['direcao'] === 'asc' ? '↑' : '↓' }}</span>@endif
                                </a>
                            </th>
                        @endforeach
                        <th class="text-right"><span class="sr-only">Ações</span></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($documentos as $documento)
                        <tr>
                            <td class="max-w-md">
                                <a href="{{ route('documentacao.documentos.show', $documento) }}" class="font-medium text-slate-900 hover:underline">{{ $documento->titulo }}</a>
                                @if ($documento->favorito)<x-icone nome="estrela" class="inline size-3.5 text-amber-500" /><span class="sr-only">(favorito)</span>@endif
                                @if ($documento->resumo)<p class="mt-0.5 line-clamp-1 text-xs text-slate-500">{{ $documento->resumo }}</p>@endif
                                @if ($documento->tags->isNotEmpty())
                                    <div class="mt-1 flex flex-wrap gap-1">
                                        @foreach ($documento->tags as $tag)
                                            <a href="{{ route('documentacao.documentos.index', ['tag' => $tag->nome]) }}" class="selo bg-slate-100 text-slate-600 hover:bg-slate-200">#{{ $tag->nome }}</a>
                                        @endforeach
                                    </div>
                                @endif
                            </td>
                            <td data-label="Tipo" class="text-sm text-slate-600">{{ $documento->tipo->rotulo() }}</td>
                            <td data-label="Categoria" class="text-sm text-slate-600">{{ $documento->categoria?->nome ?? '—' }}</td>
                            <td data-label="Status"><x-documentacao.selo-status :status="$documento->status" /></td>
                            <td data-label="Responsável" class="text-sm">{{ $documento->responsavel?->nome ?? 'Sem responsável' }}</td>
                            <td data-label="Atualizado" class="text-sm whitespace-nowrap text-slate-500 tabular-nums">{{ $documento->atualizado_em?->format('d/m/Y H:i') }}</td>
                            <td data-label="Próxima revisão" class="text-sm whitespace-nowrap tabular-nums">
                                @if ($documento->proxima_revisao_em)
                                    <span class="{{ $documento->revisaoVencida() ? 'font-medium text-red-700' : ($documento->revisaoProxima() ? 'text-amber-700' : 'text-slate-500') }}">
                                        {{ $documento->proxima_revisao_em->format('d/m/Y') }}{{ $documento->revisaoVencida() ? ' (vencida)' : '' }}
                                    </span>
                                @else
                                    <span class="text-slate-400">—</span>
                                @endif
                            </td>
                            <td>
                                <div class="flex justify-end gap-0.5">
                                    @can('update', $documento)
                                        <a href="{{ route('documentacao.documentos.edit', $documento) }}" class="botao-icone" title="Editar conteúdo" aria-label="Editar conteúdo">
                                            <x-icone nome="editar" class="size-4" />
                                        </a>
                                    @endcan
                                    @can('restaurar', $documento)
                                        <button type="button" class="botao-icone" title="Restaurar" aria-label="Restaurar documento"
                                                data-acao-remota data-metodo="PATCH" data-url="{{ route('documentacao.documentos.restaurar', $documento) }}">
                                            <x-icone nome="reabrir" class="size-4" />
                                        </button>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="py-10 text-center text-slate-500">Nenhum documento encontrado.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-4">{{ $documentos->links() }}</div>
@endsection

@extends('layouts.app')

@section('titulo', 'Fluxogramas')
@section('subtitulo', 'Diagramas de processos e procedimentos, ligados aos documentos.')

@section('acoes')
    @can('create', App\Models\Fluxograma::class)
        <button type="button" class="botao botao-primario" data-abrir-modal="{{ route('documentacao.fluxogramas.create') }}"><x-icone nome="mais" class="size-4" /> Novo fluxograma</button>
    @endcan
@endsection

@section('conteudo')
    @include('componentes.busca-simples', ['acao' => route('documentacao.fluxogramas.index'), 'placeholder' => 'Buscar fluxograma'])

    <div class="cartao-painel overflow-hidden">
        <div class="overflow-x-auto">
            <table class="tabela-padrao tabela-empilhavel">
                <thead><tr><th>Nome</th><th>Processo</th><th>Documento</th><th>Criado por</th><th>Atualizado</th></tr></thead>
                <tbody>
                    @forelse ($fluxogramas as $fluxograma)
                        <tr>
                            <td>
                                <a href="{{ route('documentacao.fluxogramas.show', $fluxograma) }}" class="font-medium text-slate-900 hover:underline">{{ $fluxograma->nome }}</a>
                                @if ($fluxograma->descricao)<p class="line-clamp-1 text-xs text-slate-500">{{ $fluxograma->descricao }}</p>@endif
                            </td>
                            <td data-label="Processo" class="text-sm">{{ $fluxograma->processo?->nome ?? '—' }}</td>
                            <td data-label="Documento" class="text-sm">{{ $fluxograma->documento?->titulo ?? '—' }}</td>
                            <td data-label="Criado por" class="text-sm">{{ $fluxograma->usuario?->nome ?? '—' }}</td>
                            <td data-label="Atualizado" class="text-sm text-slate-500 tabular-nums">{{ $fluxograma->atualizado_em?->format('d/m/Y H:i') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="py-10 text-center text-slate-500">Nenhum fluxograma encontrado.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="mt-4">{{ $fluxogramas->links() }}</div>
@endsection

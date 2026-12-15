@extends('layouts.app')

@section('titulo', 'Categorias de documentos')
@section('subtitulo', 'Categorias inativas continuam nos documentos existentes, mas não aparecem em novos cadastros.')

@section('acoes')
    @can('create', App\Models\CategoriaDocumento::class)
        <button type="button" class="botao botao-primario" data-abrir-modal="{{ route('documentacao.categorias.create') }}">Nova categoria</button>
    @endcan
@endsection

@section('conteudo')
    @include('componentes.busca-simples', ['acao' => route('documentacao.categorias.index'), 'placeholder' => 'Buscar categoria pelo nome'])

    <div class="cartao-painel overflow-hidden">
        <div class="overflow-x-auto">
            <table class="tabela-padrao tabela-empilhavel">
                <thead>
                    <tr><th>Nome</th><th>Descrição</th><th>Situação</th><th>Documentos</th><th class="text-right"><span class="sr-only">Ações</span></th></tr>
                </thead>
                <tbody>
                    @forelse ($categorias as $categoria)
                        <tr>
                            <td class="font-medium text-slate-900">{{ $categoria->nome }}</td>
                            <td data-label="Descrição" class="text-sm text-slate-600">{{ $categoria->descricao ?? '—' }}</td>
                            <td data-label="Situação"><x-situacao :ativo="$categoria->ativo" /></td>
                            <td data-label="Documentos">
                                <a href="{{ route('documentacao.documentos.index', ['categoria_id' => [$categoria->id]]) }}" class="tabular-nums hover:underline">{{ $categoria->documentos_count }}</a>
                            </td>
                            <td>
                                <div class="flex justify-end gap-0.5">
                                    @can('update', $categoria)
                                        <button type="button" class="botao-icone" title="Editar" aria-label="Editar categoria" data-abrir-modal="{{ route('documentacao.categorias.edit', $categoria) }}">
                                            <x-icone nome="editar" class="size-4" />
                                        </button>
                                    @endcan
                                    @can('delete', $categoria)
                                        <button type="button" class="botao-icone hover:text-red-700" title="Excluir" aria-label="Excluir categoria"
                                                data-acao-remota data-metodo="DELETE" data-url="{{ route('documentacao.categorias.destroy', $categoria) }}"
                                                data-confirmacao="Excluir a categoria &quot;{{ $categoria->nome }}&quot;?">
                                            <x-icone nome="lixeira" class="size-4" />
                                        </button>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="py-10 text-center text-slate-500">Nenhuma categoria encontrada.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-4">{{ $categorias->links() }}</div>
@endsection

@extends('layouts.app')

@section('titulo', 'Empresas')
@section('subtitulo', 'Empresas inativas continuam nas demandas existentes, mas não aparecem em novos cadastros.')

@section('acoes')
    @can('create', App\Models\Empresa::class)
        <button type="button" class="botao botao-primario" data-abrir-modal="{{ route('empresas.create') }}">Nova empresa</button>
    @endcan
@endsection

@section('conteudo')
    @include('componentes.busca-simples', ['acao' => route('empresas.index'), 'placeholder' => 'Buscar empresa pelo nome'])

    <div class="cartao-painel overflow-hidden">
        <div class="overflow-x-auto">
            <table class="tabela-padrao tabela-empilhavel">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Nome</th>
                        <th>Situação</th>
                        <th>Demandas</th>
                        <th>Criada em</th>
                        <th class="text-right"><span class="sr-only">Ações</span></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($empresas as $empresa)
                        <tr>
                            <td data-label="ID" class="text-slate-500 tabular-nums">#{{ $empresa->id }}</td>
                            <td class="font-medium text-slate-900">{{ $empresa->nome }}</td>
                            <td data-label="Situação"><x-situacao :ativo="$empresa->ativo" /></td>
                            <td data-label="Demandas">
                                <a href="{{ route('demandas.index', ['empresa_id' => $empresa->id]) }}" class="tabular-nums hover:underline">{{ $empresa->demandas_count }}</a>
                            </td>
                            <td data-label="Criada em" class="whitespace-nowrap text-slate-500 tabular-nums">{{ $empresa->criado_em?->format('d/m/Y') }}</td>
                            <td>
                                <div class="flex justify-end gap-0.5">
                                    @can('update', $empresa)
                                        <button type="button" class="botao-icone" title="Editar" aria-label="Editar empresa" data-abrir-modal="{{ route('empresas.edit', $empresa) }}">
                                            <x-icone nome="editar" class="size-4" />
                                        </button>
                                    @endcan
                                    @can('delete', $empresa)
                                        <button type="button" class="botao-icone hover:text-red-700" title="Excluir" aria-label="Excluir empresa"
                                                data-acao-remota data-metodo="DELETE" data-url="{{ route('empresas.destroy', $empresa) }}"
                                                data-confirmacao="Excluir a empresa &quot;{{ $empresa->nome }}&quot;?">
                                            <x-icone nome="lixeira" class="size-4" />
                                        </button>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="py-10 text-center text-slate-500">Nenhuma empresa encontrada.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-4">{{ $empresas->links() }}</div>
@endsection

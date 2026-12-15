@extends('layouts.app')

@section('titulo', 'Usuários')
@section('subtitulo', 'Usuários inativos não acessam o sistema nem recebem novas demandas.')

@section('acoes')
    @can('create', App\Models\Usuario::class)
        <button type="button" class="botao botao-primario" data-abrir-modal="{{ route('usuarios.create') }}">Novo usuário</button>
    @endcan
@endsection

@section('conteudo')
    @include('componentes.busca-simples', ['acao' => route('usuarios.index'), 'placeholder' => 'Buscar por nome ou e-mail'])

    <div class="cartao-painel overflow-hidden">
        <div class="overflow-x-auto">
            <table class="tabela-padrao tabela-empilhavel">
                <thead>
                    <tr>
                        <th>Nome</th>
                        <th>E-mail</th>
                        <th>Perfil</th>
                        <th>Empresas</th>
                        <th>Situação</th>
                        <th>Demandas</th>
                        <th class="text-right"><span class="sr-only">Ações</span></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($usuarios as $usuario)
                        <tr>
                            <td>
                                <span class="flex items-center gap-2.5">
                                    <x-iniciais :nome="$usuario->nome" class="size-7 rounded-lg text-xs" />
                                    <span class="font-medium text-slate-900">{{ $usuario->nome }}</span>
                                </span>
                            </td>
                            <td data-label="E-mail" class="whitespace-nowrap">{{ $usuario->email }}</td>
                            <td data-label="Perfil" class="text-slate-600">{{ $usuario->administrador ? 'Administrador' : 'Usuário' }}</td>
                            <td data-label="Empresas" class="whitespace-nowrap text-slate-600">
                                @if ($usuario->acessaTodasAsEmpresas())
                                    Todas
                                @else
                                    {{ $usuario->empresas_count }} {{ $usuario->empresas_count === 1 ? 'empresa' : 'empresas' }}
                                @endif
                            </td>
                            <td data-label="Situação"><x-situacao :ativo="$usuario->ativo" /></td>
                            <td data-label="Demandas">
                                <a href="{{ route('demandas.index', ['responsavel_id' => $usuario->id]) }}" class="tabular-nums hover:underline">{{ $usuario->demandas_sob_responsabilidade_count }}</a>
                            </td>
                            <td>
                                <div class="flex justify-end gap-0.5">
                                    @can('update', $usuario)
                                        <button type="button" class="botao-icone" title="Editar" aria-label="Editar usuário" data-abrir-modal="{{ route('usuarios.edit', $usuario) }}">
                                            <x-icone nome="editar" class="size-4" />
                                        </button>
                                    @endcan
                                    @can('delete', $usuario)
                                        <button type="button" class="botao-icone hover:text-red-700" title="Excluir" aria-label="Excluir usuário"
                                                data-acao-remota data-metodo="DELETE" data-url="{{ route('usuarios.destroy', $usuario) }}"
                                                data-confirmacao="Excluir o usuário &quot;{{ $usuario->nome }}&quot;?">
                                            <x-icone nome="lixeira" class="size-4" />
                                        </button>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="py-10 text-center text-slate-500">Nenhum usuário encontrado.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-4">{{ $usuarios->links() }}</div>
@endsection

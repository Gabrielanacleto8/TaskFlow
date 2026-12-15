@extends('layouts.app')

@section('titulo', 'Processos')
@section('subtitulo', 'Como a equipe trabalha: etapas, responsáveis, regras e documentos de apoio.')

@section('acoes')
    @can('create', App\Models\Processo::class)
        <a href="{{ route('documentacao.processos.create') }}" class="botao botao-primario"><x-icone nome="mais" class="size-4" /> Novo processo</a>
    @endcan
@endsection

@section('conteudo')
    <form method="GET" action="{{ route('documentacao.processos.index') }}" class="mb-4 flex flex-wrap gap-2" role="search">
        <label for="busca" class="sr-only">Pesquisar</label>
        <div class="relative w-full sm:max-w-sm">
            <x-icone nome="pesquisar" class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-slate-400" />
            <input id="busca" type="search" name="busca" value="{{ $filtros['busca'] ?? '' }}" maxlength="100" placeholder="Nome, objetivo, departamento, etapa" class="campo-formulario pl-9">
        </div>
        <label for="status" class="sr-only">Status</label>
        <select id="status" name="status" class="campo-formulario w-auto" data-enviar-ao-alterar>
            <option value="">Todos os status</option>
            @foreach (App\Enums\StatusProcesso::opcoes() as $valor => $rotulo)
                <option value="{{ $valor }}" @selected(($filtros['status'] ?? null) === $valor)>{{ $rotulo }}</option>
            @endforeach
        </select>
        <label for="empresa_id" class="sr-only">Empresa</label>
        <select id="empresa_id" name="empresa_id" class="campo-formulario w-auto" data-enviar-ao-alterar>
            <option value="">Todas as empresas</option>
            @foreach ($empresas as $id => $nome)
                <option value="{{ $id }}" @selected((int) ($filtros['empresa_id'] ?? 0) === $id)>{{ $nome }}</option>
            @endforeach
        </select>
        <button type="submit" class="botao botao-secundario">Buscar</button>
    </form>

    <div class="cartao-painel overflow-hidden">
        <div class="overflow-x-auto">
            <table class="tabela-padrao tabela-empilhavel">
                <thead><tr><th>Processo</th><th>Empresa</th><th>Departamento</th><th>Responsável</th><th>Etapas</th><th>Status</th><th>Atualizado</th></tr></thead>
                <tbody>
                    @forelse ($processos as $processo)
                        <tr>
                            <td><a href="{{ route('documentacao.processos.show', $processo) }}" class="font-medium text-slate-900 hover:underline">{{ $processo->nome }}</a></td>
                            <td data-label="Empresa" class="text-sm">{{ $processo->empresa?->nome ?? 'Todas' }}</td>
                            <td data-label="Departamento" class="text-sm">{{ $processo->departamento ?? '—' }}</td>
                            <td data-label="Responsável" class="text-sm">{{ $processo->responsavel->nome }}</td>
                            <td data-label="Etapas" class="tabular-nums">{{ $processo->etapas_count }}</td>
                            <td data-label="Status"><span class="selo {{ $processo->status->classesVisuais() }}">{{ $processo->status->rotulo() }}</span></td>
                            <td data-label="Atualizado" class="text-sm text-slate-500 tabular-nums">{{ $processo->atualizado_em?->format('d/m/Y') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="py-10 text-center text-slate-500">Nenhum processo encontrado.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="mt-4">{{ $processos->links() }}</div>
@endsection

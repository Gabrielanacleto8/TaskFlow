@extends('layouts.app')

@section('titulo', 'Modelos de documento')
@section('subtitulo', 'Estruturas prontas que preenchem o editor ao criar um documento.')

@section('acoes')
    @can('create', App\Models\ModeloDocumento::class)
        <a href="{{ route('documentacao.modelos.create') }}" class="botao botao-primario"><x-icone nome="mais" class="size-4" /> Novo modelo</a>
    @endcan
@endsection

@section('conteudo')
    <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
        @forelse ($modelos as $modelo)
            <article class="cartao-painel flex flex-col p-4 {{ $modelo->ativo ? '' : 'opacity-70' }}">
                <div class="flex items-start gap-3">
                    <span class="grid size-9 shrink-0 place-items-center rounded-lg bg-slate-100 text-slate-700"><x-icone nome="modelo" class="size-4.5" /></span>
                    <div class="min-w-0 flex-1">
                        <h2 class="font-semibold">{{ $modelo->nome }}</h2>
                        <p class="text-xs text-slate-500">{{ $modelo->tipo->rotulo() }}@unless ($modelo->ativo) · Inativo @endunless</p>
                    </div>
                </div>
                @if ($modelo->descricao)<p class="mt-2 flex-1 text-sm text-slate-600">{{ $modelo->descricao }}</p>@endif
                <div class="mt-3 flex flex-wrap items-center gap-2 border-t border-slate-200 pt-3">
                    @if ($modelo->ativo)
                        @can('create', App\Models\Documento::class)
                            <button type="button" class="botao botao-secundario px-3 py-1.5 text-xs"
                                    data-abrir-modal="{{ route('documentacao.documentos.create', ['modelo' => $modelo->id, 'tipo' => $modelo->tipo->value]) }}">Usar modelo</button>
                        @endcan
                    @endif
                    @can('update', $modelo)
                        <a href="{{ route('documentacao.modelos.edit', $modelo) }}" class="botao-icone ml-auto" title="Editar" aria-label="Editar modelo"><x-icone nome="editar" class="size-4" /></a>
                    @endcan
                    @can('delete', $modelo)
                        <button type="button" class="botao-icone hover:text-red-700" title="Excluir" aria-label="Excluir modelo"
                                data-acao-remota data-metodo="DELETE" data-url="{{ route('documentacao.modelos.destroy', $modelo) }}"
                                data-confirmacao="Excluir o modelo &quot;{{ $modelo->nome }}&quot;? Documentos já criados com ele não mudam.">
                            <x-icone nome="lixeira" class="size-4" />
                        </button>
                    @endcan
                </div>
            </article>
        @empty
            <p class="text-sm text-slate-500">Nenhum modelo cadastrado.</p>
        @endforelse
    </div>
@endsection

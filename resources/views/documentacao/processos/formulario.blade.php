@extends('layouts.app')

@section('titulo', $processo->exists ? 'Editar processo' : 'Novo processo')

@section('acoes')
    <a href="{{ $processo->exists ? route('documentacao.processos.show', $processo) : route('documentacao.processos.index') }}" class="botao botao-secundario">
        <x-icone nome="seta-esquerda" class="size-4" /> Voltar
    </a>
@endsection

@php
    $campoTexto = [
        'descricao' => 'Descrição', 'objetivo' => 'Objetivo', 'prerequisitos' => 'Pré-requisitos',
        'regras_de_execucao' => 'Regras de execução', 'condicoes' => 'Condições', 'resultado_esperado' => 'Resultado esperado',
    ];
    $participantes = $processo->exists ? $processo->participantes->pluck('id')->all() : [];
    $documentosSelecionados = $processo->exists ? $processo->documentos->pluck('id')->all() : [];
@endphp

@section('conteudo')
    <form method="POST" action="{{ $processo->exists ? route('documentacao.processos.update', $processo) : route('documentacao.processos.store') }}"
          data-formulario-assincrono class="max-w-4xl space-y-4">
        @csrf
        @if ($processo->exists) @method('PUT') @endif

        <div class="grid gap-4 md:grid-cols-2">
            <div class="md:col-span-2">
                <label for="nome" class="rotulo-formulario">Nome *</label>
                <input id="nome" name="nome" value="{{ $processo->nome }}" required maxlength="200" class="campo-formulario" autofocus>
                <x-erro-campo campo="nome" />
            </div>
            <div>
                <label for="empresa_id" class="rotulo-formulario">Empresa</label>
                <select id="empresa_id" name="empresa_id" class="campo-formulario">
                    <option value="">Todas (processo geral)</option>
                    @foreach ($empresas as $empresa)
                        <option value="{{ $empresa->id }}" @selected($processo->empresa_id === $empresa->id)>{{ $empresa->nome }}</option>
                    @endforeach
                </select>
                <x-erro-campo campo="empresa_id" />
            </div>
            <div>
                <label for="departamento" class="rotulo-formulario">Departamento</label>
                <input id="departamento" name="departamento" value="{{ $processo->departamento }}" maxlength="100" class="campo-formulario">
                <x-erro-campo campo="departamento" />
            </div>
            <div>
                <label for="responsavel_id" class="rotulo-formulario">Responsável *</label>
                <select id="responsavel_id" name="responsavel_id" required class="campo-formulario">
                    @foreach ($usuarios as $usuario)
                        <option value="{{ $usuario->id }}" @selected($processo->responsavel_id === $usuario->id)>{{ $usuario->nome }}</option>
                    @endforeach
                </select>
                <x-erro-campo campo="responsavel_id" />
            </div>
            <div>
                <label for="status" class="rotulo-formulario">Status *</label>
                <select id="status" name="status" required class="campo-formulario">
                    @foreach (App\Enums\StatusProcesso::opcoes() as $valor => $rotulo)
                        <option value="{{ $valor }}" @selected($processo->status?->value === $valor)>{{ $rotulo }}</option>
                    @endforeach
                </select>
                <x-erro-campo campo="status" />
            </div>
        </div>

        @foreach ($campoTexto as $campo => $rotulo)
            <div>
                <label for="{{ $campo }}" class="rotulo-formulario">{{ $rotulo }}</label>
                <textarea id="{{ $campo }}" name="{{ $campo }}" rows="3" maxlength="5000" class="campo-formulario">{{ $processo->{$campo} }}</textarea>
                <x-erro-campo :campo="$campo" />
            </div>
        @endforeach

        <div class="grid gap-4 md:grid-cols-2">
            <fieldset>
                <legend class="rotulo-formulario">Participantes</legend>
                <div class="max-h-56 space-y-1 overflow-y-auto rounded-lg border border-slate-200 p-2">
                    @foreach ($usuarios as $usuario)
                        <label class="flex items-center gap-2 text-sm">
                            <input type="checkbox" name="participantes[]" value="{{ $usuario->id }}" class="caixa-selecao" @checked(in_array($usuario->id, $participantes, true))>
                            {{ $usuario->nome }}
                        </label>
                    @endforeach
                </div>
                <x-erro-campo campo="participantes" />
            </fieldset>
            @include('documentacao.partes.seletor-documentos', ['nome' => 'documentos', 'selecionados' => $documentosSelecionados])
        </div>

        <div class="flex justify-end gap-2 border-t border-slate-200 pt-4">
            <button type="submit" class="botao botao-primario">Salvar processo</button>
        </div>
    </form>
@endsection

@extends('layouts.app')

@section('titulo', 'Revisões periódicas')
@section('subtitulo', 'Alertas não despublicam nada: indicam apenas que o conteúdo precisa ser conferido.')

@section('conteudo')
    @php
        $abas = ['vencida' => 'Vencidas', 'proxima' => 'Próximos '.$antecedencia.' dias', 'sem_responsavel' => 'Sem responsável'];
    @endphp
    <nav class="mb-4 flex gap-1 border-b border-slate-200" aria-label="Situação da revisão">
        @foreach ($abas as $chave => $rotulo)
            <a href="{{ route('documentacao.revisoes', ['situacao' => $chave]) }}" @if ($situacao === $chave) aria-current="page" @endif
               class="-mb-px border-b-2 px-3 py-2 text-sm {{ $situacao === $chave ? 'border-slate-900 font-semibold' : 'border-transparent text-slate-600 hover:text-slate-900' }}">{{ $rotulo }}</a>
        @endforeach
    </nav>

    <div class="cartao-painel overflow-hidden">
        <div class="overflow-x-auto">
            <table class="tabela-padrao tabela-empilhavel">
                <thead><tr><th>Documento</th><th>Responsável</th><th>Última revisão</th><th>Próxima revisão</th><th class="text-right"><span class="sr-only">Ações</span></th></tr></thead>
                <tbody>
                    @forelse ($documentos as $documento)
                        <tr>
                            <td><a href="{{ route('documentacao.documentos.show', $documento) }}" class="font-medium hover:underline">{{ $documento->titulo }}</a></td>
                            <td data-label="Responsável" class="text-sm">{{ $documento->responsavel?->nome ?? 'Sem responsável' }}</td>
                            <td data-label="Última revisão" class="text-sm tabular-nums">{{ $documento->ultima_revisao_em?->format('d/m/Y') ?? '—' }}</td>
                            <td data-label="Próxima revisão" class="text-sm tabular-nums {{ $documento->revisaoVencida() ? 'font-medium text-red-700' : '' }}">{{ $documento->proxima_revisao_em?->format('d/m/Y') ?? '—' }}</td>
                            <td class="text-right">
                                @can('registrarRevisaoPeriodica', $documento)
                                    <button type="button" class="botao botao-secundario px-3 py-1.5 text-xs" data-acao-remota data-metodo="PATCH"
                                            data-url="{{ route('documentacao.documentos.revisao-periodica', $documento) }}"
                                            data-confirmacao="Confirmar que &quot;{{ $documento->titulo }}&quot; foi conferido e continua válido?">Registrar revisão</button>
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="py-10 text-center text-slate-500">Nenhum documento nesta situação.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="mt-4">{{ $documentos->links() }}</div>
@endsection

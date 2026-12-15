@extends('layouts.app')

@section('titulo', $tituloExibido)
@section('subtitulo')
    {{ $documento->tipo->rotulo() }}@if ($documento->categoria) · {{ $documento->categoria->nome }}@endif
    @if ($documento->versaoPublicada) · versão {{ $documento->versaoPublicada->numero }} publicada em {{ $documento->publicado_em?->format('d/m/Y') }}@endif
@endsection

@section('acoes')
    <button type="button" class="botao botao-secundario" data-acao-remota data-metodo="PATCH" data-url="{{ route('documentacao.documentos.favorito', $documento) }}"
            aria-pressed="{{ $favorito ? 'true' : 'false' }}" title="{{ $favorito ? 'Remover dos favoritos' : 'Adicionar aos favoritos' }}">
        <x-icone nome="estrela" class="size-4 {{ $favorito ? 'fill-amber-400 text-amber-500' : '' }}" /> {{ $favorito ? 'Favorito' : 'Favoritar' }}
    </button>
    <button type="button" class="botao botao-secundario" data-copiar-link="{{ route('documentacao.documentos.show', $documento) }}" title="Copiar o link do documento">
        <x-icone nome="link" class="size-4" /> Compartilhar
    </button>
    @can('update', $documento)
        <a href="{{ route('documentacao.documentos.edit', $documento) }}" class="botao botao-primario"><x-icone nome="editar" class="size-4" /> Editar</a>
    @endcan
@endsection

@section('conteudo')
    @if ($documento->estaArquivado())
        <p class="mb-4 rounded-lg border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-700">
            Documento arquivado em {{ $documento->arquivado_em?->format('d/m/Y') }}. Ele não aparece nas listagens, mas continua disponível para consulta.
        </p>
    @elseif ($documento->revisaoVencida())
        <p class="mb-4 flex items-center gap-2 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
            <x-icone nome="alerta" class="size-4" /> A revisão periódica venceu em {{ $documento->proxima_revisao_em->format('d/m/Y') }}. O conteúdo pode estar desatualizado.
        </p>
    @endif

    @if ($podeVerRascunho && $documento->foiPublicado() && $documento->temAlteracoesNaoPublicadas())
        <p class="mb-4 flex flex-wrap items-center gap-2 rounded-lg border border-sky-200 bg-sky-50 px-4 py-3 text-sm text-sky-800">
            @if ($lendoVersaoPublicada)
                Você está lendo a versão publicada. O rascunho tem alterações ainda não publicadas.
                <a href="{{ route('documentacao.documentos.show', $documento) }}" class="font-medium underline">Ler o rascunho</a>
            @else
                Você está lendo o rascunho ({{ $documento->status->rotulo() }}). Os leitores veem a versão {{ $documento->versaoPublicada?->numero }}.
                <a href="{{ route('documentacao.documentos.show', [$documento, 'ler' => 'publicada']) }}" class="font-medium underline">Ler a versão publicada</a>
            @endif
        </p>
    @endif

    <div class="grid gap-6 xl:grid-cols-[14rem_minmax(0,1fr)_18rem]">
        {{-- Sumário gerado a partir dos títulos do conteúdo --}}
        <nav class="max-xl:hidden" aria-label="Sumário">
            @if ($leitura['sumario'] !== [])
                <div class="sticky top-4">
                    <p class="mb-2 text-xs font-semibold tracking-wide text-slate-500 uppercase">Neste documento</p>
                    <ul class="space-y-1 border-l border-slate-200 text-sm">
                        @foreach ($leitura['sumario'] as $item)
                            <li><a href="#{{ $item['id'] }}" class="-ml-px block border-l border-transparent py-0.5 text-slate-600 hover:border-slate-900 hover:text-slate-900 {{ $item['nivel'] === 3 ? 'pl-6' : 'pl-3' }}">{{ $item['titulo'] }}</a></li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </nav>

        <article class="min-w-0">
            @if ($documento->resumo)
                <p class="mb-6 border-l-4 border-slate-300 pl-4 text-slate-600">{{ $documento->resumo }}</p>
            @endif
            @if (trim($leitura['html']) === '')
                <div class="rounded-xl border border-dashed border-slate-300 px-6 py-12 text-center text-sm text-slate-500">
                    Este documento ainda não tem conteúdo.
                    @can('update', $documento)<a href="{{ route('documentacao.documentos.edit', $documento) }}" class="font-medium underline">Começar a escrever</a>@endcan
                </div>
            @else
                {{-- HTML higienizado no servidor (HTMLPurifier) ao salvar: seguro para exibir. --}}
                <div class="conteudo-documento">{!! $leitura['html'] !!}</div>
            @endif

            @if ($documento->anexos->isNotEmpty())
                <section class="mt-8 border-t border-slate-200 pt-4" aria-labelledby="titulo-anexos">
                    <h2 id="titulo-anexos" class="mb-2 text-sm font-semibold">Anexos</h2>
                    <ul class="grid gap-2 sm:grid-cols-2">
                        @foreach ($documento->anexos as $anexo)
                            <li>
                                <a href="{{ route('documentacao.anexos.show', [$documento, $anexo]) }}" target="_blank" rel="noopener"
                                   class="flex items-center gap-2 rounded-lg border border-slate-200 px-3 py-2 text-sm hover:bg-slate-50">
                                    <x-icone :nome="$anexo->eImagem() ? 'imagem' : 'anexo'" class="size-4 text-slate-500" />
                                    <span class="min-w-0 flex-1 truncate">{{ $anexo->nome_original }}</span>
                                    <span class="text-xs text-slate-500">{{ $anexo->tamanhoLegivel() }}</span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif
        </article>

        <aside class="space-y-4" aria-label="Informações do documento">
            <section class="cartao-painel p-4 text-sm">
                <div class="mb-3 flex items-center justify-between gap-2">
                    <x-documentacao.selo-status :status="$documento->status" />
                    <span class="flex items-center gap-1 text-xs text-slate-500" title="{{ $documento->visibilidade->descricao() }}">
                        <x-icone :nome="$documento->visibilidade->icone()" class="size-3.5" />{{ $documento->visibilidade->rotulo() }}
                    </span>
                </div>
                <dl class="space-y-2">
                    <div><dt class="text-xs text-slate-500">Autor</dt><dd>{{ $documento->autor->nome }}</dd></div>
                    <div><dt class="text-xs text-slate-500">Responsável</dt><dd>{{ $documento->responsavel?->nome ?? 'Sem responsável' }}</dd></div>
                    @if ($documento->empresa)<div><dt class="text-xs text-slate-500">Empresa</dt><dd>{{ $documento->empresa->nome }}</dd></div>@endif
                    @if ($documento->sistema || $documento->projeto || $documento->modulo)
                        <div><dt class="text-xs text-slate-500">Sistema / projeto / módulo</dt><dd>{{ collect([$documento->sistema, $documento->projeto, $documento->modulo])->filter()->implode(' / ') }}</dd></div>
                    @endif
                    <div><dt class="text-xs text-slate-500">Criado em</dt><dd class="tabular-nums">{{ $documento->criado_em?->format('d/m/Y H:i') }}</dd></div>
                    <div><dt class="text-xs text-slate-500">Atualizado em</dt><dd class="tabular-nums">{{ $documento->atualizado_em?->format('d/m/Y H:i') }}</dd></div>
                    @if ($documento->frequencia_revisao_em_dias || $documento->proxima_revisao_em)
                        <div>
                            <dt class="text-xs text-slate-500">Revisão periódica</dt>
                            <dd class="tabular-nums">
                                Última: {{ $documento->ultima_revisao_em?->format('d/m/Y') ?? '—' }}<br>
                                Próxima: <span class="{{ $documento->revisaoVencida() ? 'font-medium text-red-700' : ($documento->revisaoProxima() ? 'text-amber-700' : '') }}">{{ $documento->proxima_revisao_em?->format('d/m/Y') ?? '—' }}</span>
                            </dd>
                        </div>
                    @endif
                </dl>
                @if ($documento->tags->isNotEmpty())
                    <div class="mt-3 flex flex-wrap gap-1">
                        @foreach ($documento->tags as $tag)
                            <a href="{{ route('documentacao.documentos.index', ['tag' => $tag->nome]) }}" class="selo bg-slate-100 text-slate-600 hover:bg-slate-200">#{{ $tag->nome }}</a>
                        @endforeach
                    </div>
                @endif
            </section>

            @include('documentacao.documentos.partes.acoes-do-fluxo')

            <section class="cartao-painel p-4 text-sm">
                <h2 class="mb-2 font-semibold">Ações</h2>
                <div class="flex flex-col items-start gap-1.5">
                    @can('update', $documento)
                        <button type="button" class="hover:underline" data-abrir-modal="{{ route('documentacao.documentos.propriedades', $documento) }}">Editar propriedades</button>
                    @endcan
                    <a href="{{ route('documentacao.versoes.index', $documento) }}" class="hover:underline">Histórico de versões e decisões</a>
                    @can('duplicar', $documento)
                        <button type="button" class="hover:underline" data-acao-remota data-metodo="POST" data-url="{{ route('documentacao.documentos.duplicar', $documento) }}">Duplicar</button>
                    @endcan
                    @can('registrarRevisaoPeriodica', $documento)
                        <button type="button" class="hover:underline" data-acao-remota data-metodo="PATCH" data-url="{{ route('documentacao.documentos.revisao-periodica', $documento) }}"
                                data-confirmacao="Confirmar que o conteúdo publicado foi conferido e continua válido? A próxima revisão será recalculada.">Registrar revisão periódica</button>
                    @endcan
                    @can('arquivar', $documento)
                        <button type="button" class="hover:underline" data-acao-remota data-metodo="PATCH" data-url="{{ route('documentacao.documentos.arquivar', $documento) }}"
                                data-confirmacao="Arquivar este documento? Ele sai das listagens, mas pode ser restaurado.">Arquivar</button>
                    @endcan
                    @can('restaurar', $documento)
                        <button type="button" class="hover:underline" data-acao-remota data-metodo="PATCH" data-url="{{ route('documentacao.documentos.restaurar', $documento) }}">Restaurar do arquivo</button>
                    @endcan
                    @can('delete', $documento)
                        <button type="button" class="text-red-700 hover:underline" data-acao-remota data-metodo="DELETE" data-url="{{ route('documentacao.documentos.destroy', $documento) }}"
                                data-confirmacao="Excluir definitivamente este documento, suas versões e anexos? Esta ação não pode ser desfeita.">Excluir</button>
                    @endcan
                </div>
            </section>

            @include('documentacao.documentos.partes.vinculos')
        </aside>
    </div>
@endsection

{{-- Aba "Documentação" dos detalhes da demanda: documentos e processos vinculados. --}}
<div role="tabpanel" id="painel-documentacao" aria-labelledby="aba-documentacao" hidden class="space-y-5 text-sm">
    <section>
        <div class="mb-2 flex items-center justify-between gap-2">
            <h4 class="font-semibold">Documentos</h4>
            @can('create', App\Models\Documento::class)
                <a href="{{ route('documentacao.documentos.create', ['demanda' => $demanda->id]) }}" class="botao botao-secundario px-3 py-1.5 text-xs"
                   data-abrir-modal="{{ route('documentacao.documentos.create', ['demanda' => $demanda->id]) }}">
                    <x-icone nome="mais" class="size-3.5" /> Criar documentação
                </a>
            @endcan
        </div>
        <ul class="divide-y divide-slate-200 rounded-lg border border-slate-200">
            @forelse ($documentacao['documentos'] as $documento)
                <li class="flex items-center gap-2 px-3 py-2">
                    <x-icone nome="documento" class="size-4 text-slate-500" />
                    <a href="{{ route('documentacao.documentos.show', $documento) }}" class="min-w-0 flex-1 truncate hover:underline">{{ $documento->titulo }}</a>
                    <x-documentacao.selo-status :status="$documento->status" />
                    @if ($documentacao['podeVincular'])
                        <button type="button" class="botao-icone hover:text-red-700" title="Remover vínculo" aria-label="Remover vínculo com {{ $documento->titulo }}"
                                data-acao-remota data-metodo="DELETE" data-url="{{ route('documentacao.vinculos.demanda.documento.destroy', [$demanda, $documento]) }}"
                                data-confirmacao="Remover o vínculo com o documento &quot;{{ $documento->titulo }}&quot;? O documento não é excluído.">
                            <x-icone nome="fechar" class="size-3.5" />
                        </button>
                    @endif
                </li>
            @empty
                <li class="px-3 py-3 text-slate-500">Nenhum documento vinculado.</li>
            @endforelse
        </ul>
        @if ($documentacao['podeVincular'] && $documentacao['documentosDisponiveis']->isNotEmpty())
            <form method="POST" action="{{ route('documentacao.vinculos.demanda.store', $demanda) }}" data-formulario-assincrono class="mt-2 flex gap-2">
                @csrf
                <label for="vincular-documento" class="sr-only">Documento</label>
                <select id="vincular-documento" name="documento_id" required class="campo-formulario">
                    <option value="">Vincular um documento existente…</option>
                    @foreach ($documentacao['documentosDisponiveis'] as $opcao)<option value="{{ $opcao->id }}">{{ $opcao->titulo }}</option>@endforeach
                </select>
                <button type="submit" class="botao botao-secundario">Vincular</button>
            </form>
            <x-erro-campo campo="documento_id" />
        @endif
    </section>

    @can('viewAny', App\Models\Processo::class)
        <section>
            <h4 class="mb-2 font-semibold">Processos</h4>
            <ul class="divide-y divide-slate-200 rounded-lg border border-slate-200">
                @forelse ($documentacao['processos'] as $processo)
                    <li class="flex items-center gap-2 px-3 py-2">
                        <x-icone nome="processo" class="size-4 text-slate-500" />
                        <a href="{{ route('documentacao.processos.show', $processo) }}" class="min-w-0 flex-1 truncate hover:underline">{{ $processo->nome }}</a>
                        @if ($documentacao['podeVincular'])
                            <button type="button" class="botao-icone hover:text-red-700" title="Remover vínculo" aria-label="Remover vínculo com {{ $processo->nome }}"
                                    data-acao-remota data-metodo="DELETE" data-url="{{ route('documentacao.vinculos.demanda.processo.destroy', [$demanda, $processo]) }}"
                                    data-confirmacao="Remover o vínculo com o processo &quot;{{ $processo->nome }}&quot;?">
                                <x-icone nome="fechar" class="size-3.5" />
                            </button>
                        @endif
                    </li>
                @empty
                    <li class="px-3 py-3 text-slate-500">Nenhum processo vinculado.</li>
                @endforelse
            </ul>
            @if ($documentacao['podeVincular'] && $documentacao['processosDisponiveis']->isNotEmpty())
                <form method="POST" action="{{ route('documentacao.vinculos.demanda.store', $demanda) }}" data-formulario-assincrono class="mt-2 flex gap-2">
                    @csrf
                    <label for="vincular-processo" class="sr-only">Processo</label>
                    <select id="vincular-processo" name="processo_id" required class="campo-formulario">
                        <option value="">Vincular um processo…</option>
                        @foreach ($documentacao['processosDisponiveis'] as $opcao)<option value="{{ $opcao->id }}">{{ $opcao->nome }}</option>@endforeach
                    </select>
                    <button type="submit" class="botao botao-secundario">Vincular</button>
                </form>
                <x-erro-campo campo="processo_id" />
            @endif
        </section>
    @endcan
</div>

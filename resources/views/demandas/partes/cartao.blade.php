{{-- Cartão do Kanban: clicar abre os detalhes; arrastar muda o status. Também é devolvido pelo servidor após cada movimentação. --}}
<li data-cartao-demanda data-id="{{ $demanda->id }}" data-status="{{ $demanda->status->value }}"
    data-url-status="{{ route('demandas.alterar-status', $demanda) }}"
    data-abrir-modal="{{ route('demandas.show', $demanda) }}"
    @class([
        'group/cartao relative cursor-pointer rounded-lg border bg-white p-3 shadow-xs transition-shadow hover:shadow-md',
        'border-slate-200' => ! $demanda->estaAtrasada(),
        'border-red-300' => $demanda->estaAtrasada(),
    ])>
    <p class="truncate text-xs text-slate-500">
        {{ $demanda->empresa->nome }}@if ($demanda->modulo) · <span class="text-slate-700">{{ $demanda->modulo }}</span>@endif
    </p>
    <p @class(['mt-0.5 min-w-0 text-sm font-medium break-words', 'text-slate-500 line-through' => $demanda->status->estaConcluida(), 'text-slate-900' => ! $demanda->status->estaConcluida()])>
        {{ $demanda->titulo }}
    </p>

    <div class="mt-2 flex flex-wrap items-center gap-x-2 gap-y-1">
        <x-selo-tipo :tipo="$demanda->tipo" />
        <x-selo-prioridade :prioridade="$demanda->prioridade" />
        @if ($demanda->prazo)
            <x-prazo :demanda="$demanda" formato="d/m" />
        @endif
        @if ($demanda->imagens_count > 0)
            <span class="inline-flex items-center gap-0.5 text-xs text-slate-500 tabular-nums" title="Imagens">
                <x-icone nome="imagem" class="size-3.5" />{{ $demanda->imagens_count }}
                <span class="sr-only">{{ $demanda->imagens_count === 1 ? 'imagem' : 'imagens' }}</span>
            </span>
        @endif
        <x-iniciais :nome="$demanda->responsavel->nome" class="ml-auto size-6 text-[11px]" />
    </div>

</li>

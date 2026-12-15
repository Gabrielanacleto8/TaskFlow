{{-- Resumo da demanda, logo abaixo do título: selos e os dados principais (empresa, solicitante, responsável e prazo). --}}
<div class="mt-3 flex flex-wrap items-center gap-2">
    <x-demanda.status :status="$demanda->status" />
    <x-demanda.prioridade :prioridade="$demanda->prioridade" com-fundo prefixo />
    <x-demanda.tipo :tipo="$demanda->tipo" />
</div>

<dl class="mt-4 grid grid-cols-1 gap-x-6 gap-y-4 rounded-card border border-line px-4 py-3 sm:grid-cols-2">
    <div class="flex min-w-0 flex-col gap-1">
        <dt class="text-label text-ink-subtle">Empresa</dt>
        <dd class="flex min-w-0 items-center gap-2 text-body-strong">
            <x-icone nome="empresa" traco="2" class="size-4 text-ink-subtle" />
            <span class="truncate" title="{{ $demanda->empresa->nome }}">{{ $demanda->empresa->nome }}</span>
        </dd>
    </div>
    <div class="flex min-w-0 flex-col gap-1">
        <dt class="text-label text-ink-subtle">Solicitante</dt>
        <dd class="flex min-w-0 items-center gap-2 text-body-strong">
            @if ($demanda->solicitante)
                <x-demanda.avatar :nome="$demanda->solicitante" variante="suave" class="size-6" />
                <span class="truncate" title="{{ $demanda->solicitante }}">{{ $demanda->solicitante }}</span>
            @else
                <span class="font-normal text-ink-subtle">Não informado</span>
            @endif
        </dd>
    </div>
    <div class="flex min-w-0 flex-col gap-1">
        <dt class="text-label text-ink-subtle">Responsável</dt>
        <dd class="flex min-w-0 items-center gap-2 text-body-strong">
            <x-demanda.avatar :nome="$demanda->responsavel->nome" class="size-6" />
            <span class="truncate">{{ $demanda->responsavel->nome }}</span>
        </dd>
    </div>
    <div class="flex min-w-0 flex-col gap-1">
        <dt class="text-label text-ink-subtle">Prazo</dt>
        <dd class="flex min-w-0 items-center gap-2 text-body-strong">
            <x-icone nome="calendario" traco="2" class="size-4 {{ $demanda->estaAtrasada() ? 'text-danger' : 'text-ink-subtle' }}" />
            <x-demanda.prazo :demanda="$demanda" formato="d/m/Y" class="{{ $demanda->prazo ? '' : 'font-normal' }}" />
            @if (! $demanda->prazo && auth()->user()->can('update', $demanda))
                <button type="button" class="ds-botao-texto" data-abrir-modal="{{ route('demandas.edit', $demanda) }}">Definir</button>
            @endif
        </dd>
    </div>
</dl>

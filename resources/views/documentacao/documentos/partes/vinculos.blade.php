{{-- Demandas, processos e fluxogramas ligados ao documento. --}}
<section class="cartao-painel p-4 text-sm" aria-labelledby="titulo-vinculos">
    <h2 id="titulo-vinculos" class="mb-2 font-semibold">Demandas relacionadas</h2>
    <ul class="space-y-1.5">
        @forelse ($demandas as $demanda)
            <li class="flex items-start justify-between gap-2">
                <a href="{{ route('demandas.show', $demanda) }}" class="min-w-0 hover:underline">
                    <span class="text-ink-subtle tabular-nums">#{{ $demanda->id }}</span> {{ $demanda->titulo }}
                </a>
                @can('update', $documento)
                    <button type="button" class="botao-icone shrink-0 hover:text-danger" title="Remover vínculo" aria-label="Remover vínculo com a demanda #{{ $demanda->id }}"
                            data-acao-remota data-metodo="DELETE" data-url="{{ route('documentacao.vinculos.documento.destroy', [$documento, $demanda]) }}"
                            data-confirmacao="Remover o vínculo com a demanda #{{ $demanda->id }}?">
                        <x-icone nome="fechar" class="size-3.5" />
                    </button>
                @endcan
            </li>
        @empty
            <li class="text-ink-subtle">Nenhuma demanda vinculada.</li>
        @endforelse
    </ul>
    @can('update', $documento)
        <form method="POST" action="{{ route('documentacao.vinculos.documento.store', $documento) }}" data-formulario-assincrono class="mt-3 flex gap-2">
            @csrf
            <label for="vincular-demanda" class="sr-only">Número da demanda</label>
            <input id="vincular-demanda" name="demanda_id" type="number" min="1" required class="campo-formulario" placeholder="Nº da demanda">
            <button type="submit" class="botao botao-secundario">Vincular</button>
        </form>
        <x-erro-campo campo="demanda_id" />
    @endcan

    @if ($documento->processos->isNotEmpty())
        <h2 class="mt-4 mb-2 font-semibold">Processos</h2>
        <ul class="space-y-1">
            @foreach ($documento->processos as $processo)
                <li><a href="{{ route('documentacao.processos.show', $processo) }}" class="hover:underline">{{ $processo->nome }}</a></li>
            @endforeach
        </ul>
    @endif
    @if ($documento->fluxogramas->isNotEmpty())
        <h2 class="mt-4 mb-2 font-semibold">Fluxogramas</h2>
        <ul class="space-y-1">
            @foreach ($documento->fluxogramas as $fluxograma)
                <li><a href="{{ route('documentacao.fluxogramas.show', $fluxograma) }}" class="hover:underline">{{ $fluxograma->nome }}</a></li>
            @endforeach
        </ul>
    @endif
</section>

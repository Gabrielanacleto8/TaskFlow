{{-- Seletor das visualizações do Acompanhamento. Os filtros atuais (como vieram na URL) seguem para a outra visualização. --}}
@php
    $visualizacoes = [
        ['rota' => 'demandas.kanban', 'rotulo' => 'Quadro', 'icone' => 'kanban'],
        ['rota' => 'demandas.index', 'rotulo' => 'Tabela', 'icone' => 'tabela'],
    ];
@endphp

<nav aria-label="Visualização" class="inline-flex rounded-botao border border-line bg-subtle p-0.5">
    @foreach ($visualizacoes as $visualizacao)
        @php $ativa = request()->routeIs($visualizacao['rota']); @endphp
        <a href="{{ route($visualizacao['rota'], request()->except(['page', 'ordenar', 'direcao'])) }}" @if ($ativa) aria-current="page" @endif
           @class([
               'flex items-center gap-1.5 rounded-chip px-3 py-1.5 text-sm transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent',
               'bg-surface font-medium text-ink shadow-botao' => $ativa,
               'text-ink-muted hover:text-ink' => ! $ativa,
           ])>
            <x-icone :nome="$visualizacao['icone']" class="size-4" />{{ $visualizacao['rotulo'] }}
        </a>
    @endforeach
</nav>

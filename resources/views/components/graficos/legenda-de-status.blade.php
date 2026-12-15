{{-- Legenda dos status, na ordem do fluxo. $totais (opcional) acrescenta a quantidade de cada um. --}}
@props(['totais' => null])

<ul {{ $attributes->class('flex flex-wrap gap-x-4 gap-y-1 text-xs text-slate-600') }}>
    @foreach (App\Enums\StatusDemanda::cases() as $status)
        <li class="flex items-center gap-1.5">
            <span class="size-2.5 rounded-sm {{ $status->corDoMarcador() }}" aria-hidden="true"></span>
            {{ $status->rotulo() }}
            @if ($totais !== null)
                <span class="font-medium text-slate-900">{{ $totais[$status->value] }}</span>
            @endif
        </li>
    @endforeach
</ul>

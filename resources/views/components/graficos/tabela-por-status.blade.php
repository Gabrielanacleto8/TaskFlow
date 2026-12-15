{{-- Visão em tabela dos gráficos por status: uma linha por grupo, uma coluna por status. --}}
@props(['grupos', 'rotuloDoGrupo'])

<table class="tabela-padrao text-xs">
    <thead>
        <tr>
            <th>{{ $rotuloDoGrupo }}</th>
            @foreach (App\Enums\StatusDemanda::cases() as $status)
                <th class="text-right">{{ $status->rotulo() }}</th>
            @endforeach
            <th class="text-right">Total</th>
        </tr>
    </thead>
    <tbody>
        @foreach ($grupos as $grupo)
            <tr>
                <td>{{ $grupo['nome'] }}</td>
                @foreach (App\Enums\StatusDemanda::cases() as $status)
                    <td class="text-right tabular-nums">{{ $grupo['totaisPorStatus'][$status->value] }}</td>
                @endforeach
                <td class="text-right font-medium tabular-nums">{{ $grupo['total'] }}</td>
            </tr>
        @endforeach
    </tbody>
</table>

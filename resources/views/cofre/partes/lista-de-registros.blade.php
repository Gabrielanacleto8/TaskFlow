{{-- Lista de registros de acesso do cofre. Parâmetros: $registros, $comCredencial (exibe o título da credencial). --}}
@if ($registros->isEmpty())
    <p class="py-6 text-center text-body text-ink-subtle">Nenhum acesso registrado.</p>
@else
    <ul class="divide-y divide-line">
        @foreach ($registros as $registro)
            <li class="flex items-center gap-3 py-2.5">
                <span class="inline-flex size-7 shrink-0 items-center justify-center rounded-full bg-subtle text-ink-muted">
                    <x-icone :nome="$registro->acao->icone()" class="size-3.5" />
                </span>
                <span class="min-w-0 flex-1 text-body">
                    <span class="font-medium text-ink">{{ $registro->usuario?->nome ?? 'Usuário removido' }}</span>
                    <span class="text-ink-muted">{{ mb_strtolower($registro->descricao()) }}</span>
                    @if ($comCredencial)
                        <span class="text-ink-muted">·</span> <span class="text-ink">{{ $registro->titulo_da_credencial }}</span>
                        @unless ($registro->credencial_id)<span class="text-caption text-ink-subtle">(excluída)</span>@endunless
                    @endif
                </span>
                <span class="shrink-0 text-right text-caption text-ink-subtle tabular-nums" title="IP {{ $registro->ip ?? '—' }}">
                    {{ $registro->registrado_em->format('d/m/Y H:i') }}
                </span>
            </li>
        @endforeach
    </ul>
@endif

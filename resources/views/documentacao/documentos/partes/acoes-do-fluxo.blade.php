{{-- Decisões do fluxo de aprovação disponíveis ao usuário (cada uma verificada também no backend). --}}
@php
    $decisoes = array_filter([
        Gate::allows('enviarParaRevisao', $documento) ? ['enviar_para_revisao', 'Enviar para aprovação', 'botao-primario', false] : null,
        Gate::allows('revisar', $documento) ? ['aprovar_revisao', 'Aprovar revisão', 'botao-primario', false] : null,
        Gate::allows('revisar', $documento) ? ['devolver', 'Devolver para ajustes', 'botao-secundario', true] : null,
        Gate::allows('aprovar', $documento) ? ['publicar', 'Aprovar e publicar', 'botao-primario', false] : null,
        Gate::allows('aprovar', $documento) ? ['devolver', 'Devolver para ajustes', 'botao-secundario', true] : null,
        Gate::allows('aprovar', $documento) ? ['rejeitar', 'Rejeitar', 'botao-perigo', true] : null,
    ]);
    $decisoes = collect($decisoes)->unique(fn ($decisao) => $decisao[0])->values();
@endphp

@if ($decisoes->isNotEmpty())
    <section class="cartao-painel p-4 text-sm" aria-labelledby="titulo-fluxo">
        <h2 id="titulo-fluxo" class="mb-1 font-semibold">Aprovação</h2>
        <p class="mb-3 text-xs text-ink-subtle">Toda decisão fica registrada no histórico com usuário, data e observação.</p>
        @foreach ($decisoes as [$decisao, $rotulo, $classe, $exigeObservacao])
            <form method="POST" action="{{ route('documentacao.documentos.decisao', $documento) }}" data-formulario-assincrono class="mb-2 space-y-2">
                @csrf
                @method('PATCH')
                <input type="hidden" name="decisao" value="{{ $decisao }}">
                @if ($exigeObservacao)
                    <details>
                        <summary class="botao botao-secundario w-full">{{ $rotulo }}</summary>
                        <div class="mt-2 space-y-2">
                            <label class="sr-only" for="observacao-{{ $decisao }}">Motivo</label>
                            <textarea id="observacao-{{ $decisao }}" name="observacao" rows="3" maxlength="1000" required class="campo-formulario" placeholder="Explique o motivo para o autor"></textarea>
                            <x-erro-campo campo="observacao" />
                            <button type="submit" class="botao {{ $classe }} w-full">Confirmar: {{ mb_strtolower($rotulo) }}</button>
                        </div>
                    </details>
                @else
                    <label class="sr-only" for="observacao-{{ $decisao }}">Observação</label>
                    <input id="observacao-{{ $decisao }}" name="observacao" maxlength="1000" class="campo-formulario" placeholder="Observação (opcional)">
                    <button type="submit" class="botao {{ $classe }} w-full">{{ $rotulo }}</button>
                @endif
            </form>
        @endforeach
    </section>
@endif

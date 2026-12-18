@extends(request()->ajax() ? 'layouts.modal' : 'layouts.app')

@section('titulo', $credencial->titulo)
@section('classes_da_raiz', 'ds')

@php
    $preenchidos = $credencial->camposPreenchidos();
    $urlRevelar = route('cofre.revelar', $credencial);
    $segundosVisivel = config('taskflow.cofre.segundos_visivel');
@endphp

@section('conteudo')
    <div class="ds" data-abas>
        {{-- Resumo: tipo, quem pode ver e endereço --}}
        <div class="flex flex-wrap items-center gap-2">
            <span class="ds-chip"><x-icone :nome="$credencial->tipo->icone()" class="size-3.5" />{{ $credencial->tipo->rotulo() }}</span>
            @if ($credencial->ehPrivada())
                <span class="ds-chip"><x-icone nome="cadeado" class="size-3.5" />Privada · só você vê</span>
            @else
                <span class="ds-chip"><x-icone nome="empresa" class="size-3.5" />{{ $credencial->empresa->nome }}</span>
            @endif
        </div>

        @if ($registros !== null)
            <div role="tablist" aria-label="Seções da credencial" class="sticky top-0 z-10 mt-2 flex gap-6 border-b border-line bg-surface pt-3">
                <button type="button" role="tab" id="aba-credencial" aria-controls="painel-credencial" aria-selected="true" class="ds-aba" data-aba="painel-credencial">Credencial</button>
                <button type="button" role="tab" id="aba-acessos" aria-controls="painel-acessos" aria-selected="false" tabindex="-1" class="ds-aba" data-aba="painel-acessos">
                    Acessos <span class="ds-contador">{{ $registros->count() }}</span>
                </button>
            </div>
        @endif

        <div role="tabpanel" id="painel-credencial" aria-labelledby="aba-credencial" class="pt-5">
            <dl class="divide-y divide-line rounded-card border border-line">
                @if ($credencial->endereco)
                    <div class="flex items-center gap-3 px-4 py-3">
                        <dt class="w-24 shrink-0 text-label text-ink-subtle">Endereço</dt>
                        <dd class="min-w-0 flex-1 truncate text-body">
                            @if ($credencial->linkDoEndereco())
                                <a href="{{ $credencial->linkDoEndereco() }}" target="_blank" rel="noopener noreferrer" class="text-accent hover:underline">{{ $credencial->endereco }}</a>
                            @else
                                {{ $credencial->endereco }}
                            @endif
                        </dd>
                    </div>
                @endif

                @foreach (['usuario' => 'Usuário', 'senha' => 'Senha'] as $campo => $rotulo)
                    <div class="flex items-center gap-3 px-4 py-3" data-segredo data-url="{{ $urlRevelar }}" data-campo="{{ $campo }}" data-segundos="{{ $segundosVisivel }}">
                        <dt class="w-24 shrink-0 text-label text-ink-subtle">{{ $rotulo }}</dt>
                        <dd class="flex min-w-0 flex-1 items-center gap-1">
                            @if ($preenchidos[$campo])
                                <span class="min-w-0 flex-1 truncate font-mono-ui text-body tracking-wider" data-valor-segredo aria-live="polite">••••••••••</span>
                                <button type="button" class="ds-botao-icone" data-revelar-segredo title="Mostrar {{ mb_strtolower($rotulo) }}" aria-label="Mostrar {{ mb_strtolower($rotulo) }}">
                                    <x-icone nome="olho" class="size-4" />
                                </button>
                                <button type="button" class="ds-botao-icone" data-copiar-segredo="{{ $urlRevelar }}" data-campo="{{ $campo }}" title="Copiar {{ mb_strtolower($rotulo) }}" aria-label="Copiar {{ mb_strtolower($rotulo) }}">
                                    <x-icone nome="copiar" class="size-4" />
                                </button>
                            @else
                                <span class="text-body text-ink-subtle">Não informado</span>
                            @endif
                        </dd>
                    </div>
                @endforeach
            </dl>

            @if ($preenchidos['anotacoes'])
                <section class="mt-5" data-segredo data-url="{{ $urlRevelar }}" data-campo="anotacoes" data-segundos="{{ $segundosVisivel }}">
                    <div class="mb-2 flex items-center justify-between">
                        <h3 class="text-overline text-ink-subtle uppercase">Anotações</h3>
                        <button type="button" class="ds-botao-texto" data-revelar-segredo>Mostrar anotações</button>
                    </div>
                    <p class="rounded-card bg-subtle px-4 py-3 text-body whitespace-pre-line text-ink-muted" data-valor-segredo aria-live="polite">Protegidas. Mostre para ler.</p>
                </section>
            @endif

            <p class="mt-5 flex flex-wrap items-center gap-x-4 gap-y-1 text-caption text-ink-subtle">
                <span>Criada por {{ $credencial->dono?->nome ?? 'usuário removido' }} em {{ $credencial->criado_em?->format('d/m/Y') }}</span>
                @if ($credencial->atualizadoPor)
                    <span>Atualizada por {{ $credencial->atualizadoPor->nome }} em {{ $credencial->atualizado_em?->format('d/m/Y H:i') }}</span>
                @endif
                @if ($credencial->senha_alterada_em)
                    <span>Senha alterada {{ $credencial->senha_alterada_em->diffForHumans() }}</span>
                @endif
            </p>
            <p class="mt-2 text-caption text-ink-subtle">Valores revelados somem em {{ $segundosVisivel }} s. Cada visualização ou cópia fica registrada.</p>
        </div>

        @if ($registros !== null)
            <div role="tabpanel" id="painel-acessos" aria-labelledby="aba-acessos" class="pt-5" hidden>
                @include('cofre.partes.lista-de-registros', ['registros' => $registros, 'comCredencial' => false])
            </div>
        @endif
    </div>
@endsection

@section('rodape')
    @can('delete', $credencial)
        <button type="button" class="ds-botao ds-botao-perigo-fantasma" data-acao-remota data-metodo="DELETE" data-url="{{ route('cofre.destroy', $credencial) }}"
                data-confirmacao="Excluir a credencial &quot;{{ $credencial->titulo }}&quot;? Os segredos serão apagados e não poderão ser recuperados."
                data-rotulo-confirmacao="Excluir definitivamente">
            <x-icone nome="lixeira" class="size-4" />Excluir
        </button>
    @endcan
    <span class="flex-1"></span>
    @can('update', $credencial)
        <button type="button" class="ds-botao ds-botao-secundario" data-abrir-modal="{{ route('cofre.edit', $credencial) }}"><x-icone nome="editar" class="size-4" />Editar</button>
    @endcan
    <button type="button" class="ds-botao ds-botao-primario" data-fechar-modal>Fechar</button>
@endsection

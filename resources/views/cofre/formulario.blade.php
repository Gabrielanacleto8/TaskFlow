@extends(request()->ajax() ? 'layouts.modal' : 'layouts.app')

@section('titulo', $credencial->exists ? 'Editar credencial' : 'Nova credencial')

{{--
    Os segredos nunca vêm preenchidos: na edição, campo vazio mantém o valor atual.
    "Carregar atual" busca o valor pela rota de revelar (o acesso fica registrado).
--}}
@php
    $preenchidos = $credencial->exists ? $credencial->camposPreenchidos() : ['usuario' => false, 'senha' => false, 'anotacoes' => false];
    $urlRevelar = $credencial->exists ? route('cofre.revelar', $credencial) : null;
    $empresaAtual = old('empresa_id', $credencial->empresa_id);
@endphp

@section('conteudo')
    <form method="POST" action="{{ $credencial->exists ? route('cofre.update', $credencial) : route('cofre.store') }}"
          data-formulario-assincrono class="grid gap-4 sm:grid-cols-2" autocomplete="off">
        @csrf
        @if ($credencial->exists) @method('PUT') @endif

        <div class="sm:col-span-2">
            <label for="titulo" class="rotulo-formulario">Título *</label>
            <input id="titulo" name="titulo" value="{{ old('titulo', $credencial->titulo) }}" required maxlength="150" class="campo-formulario"
                   placeholder="Ex.: Painel administrativo do cliente" autofocus>
            <x-erro-campo campo="titulo" />
        </div>

        <div>
            <label for="tipo" class="rotulo-formulario">Tipo *</label>
            <select id="tipo" name="tipo" required class="campo-formulario">
                @foreach (App\Enums\TipoCredencial::cases() as $opcao)
                    <option value="{{ $opcao->value }}" @selected(old('tipo', $credencial->tipo?->value) === $opcao->value)>{{ $opcao->rotulo() }}</option>
                @endforeach
            </select>
            <x-erro-campo campo="tipo" />
        </div>

        <div>
            <label for="empresa_id" class="rotulo-formulario">Quem pode ver *</label>
            <select id="empresa_id" name="empresa_id" class="campo-formulario">
                <option value="">Só eu (privada)</option>
                @foreach ($empresas as $empresa)
                    <option value="{{ $empresa->id }}" @selected((string) $empresaAtual === (string) $empresa->id)>Quem acessa {{ $empresa->nome }}</option>
                @endforeach
            </select>
            <x-erro-campo campo="empresa_id" />
            @if ($empresas->isEmpty())
                <p class="mt-1 text-xs text-ink-subtle">Para compartilhar com uma empresa, é preciso a permissão de gerenciar o cofre.</p>
            @endif
        </div>

        <div class="sm:col-span-2">
            <label for="endereco" class="rotulo-formulario">Endereço</label>
            <input id="endereco" name="endereco" value="{{ old('endereco', $credencial->endereco) }}" maxlength="255" class="campo-formulario"
                   placeholder="https://… ou host:porta">
            <x-erro-campo campo="endereco" />
        </div>

        @foreach (['usuario' => ['Usuário / login', 'text', 255], 'senha' => ['Senha / token', 'password', 1000]] as $campo => [$rotulo, $tipoDoCampo, $maximo])
            <div class="sm:col-span-2" data-segredo @if ($urlRevelar) data-url="{{ $urlRevelar }}" @endif data-campo="{{ $campo }}">
                <div class="flex items-center justify-between">
                    <label for="{{ $campo }}" class="rotulo-formulario">{{ $rotulo }}</label>
                    @if ($preenchidos[$campo])
                        <button type="button" class="mb-1 text-xs text-accent hover:underline" data-carregar-segredo>Carregar atual</button>
                    @endif
                </div>
                <div class="relative">
                    <input id="{{ $campo }}" name="{{ $campo }}" type="{{ $tipoDoCampo }}" maxlength="{{ $maximo }}"
                           class="campo-formulario {{ $campo === 'senha' ? 'pr-20 font-mono-ui' : '' }}" data-campo-segredo
                           autocomplete="{{ $campo === 'senha' ? 'new-password' : 'off' }}" spellcheck="false" autocapitalize="off"
                           @if ($preenchidos[$campo]) placeholder="•••••••• (deixe em branco para manter)" @endif>
                    @if ($campo === 'senha')
                        <div class="absolute inset-y-0 right-1 flex items-center">
                            <button type="button" class="botao-icone" data-alternar-visibilidade="senha" title="Mostrar senha" aria-label="Mostrar senha">
                                <x-icone nome="olho" class="size-4" />
                            </button>
                            <button type="button" class="botao-icone" data-gerar-senha="senha" title="Gerar senha forte" aria-label="Gerar senha forte">
                                <x-icone nome="gerar" class="size-4" />
                            </button>
                        </div>
                    @endif
                </div>
                <x-erro-campo :campo="$campo" />
                @if ($preenchidos[$campo])
                    <label class="mt-1 inline-flex items-center gap-2 text-xs text-ink-muted">
                        <input type="checkbox" name="limpar[]" value="{{ $campo }}" class="caixa-selecao"> Apagar {{ $campo === 'senha' ? 'a senha' : 'o usuário' }} guardado
                    </label>
                @endif
            </div>
        @endforeach

        <div class="sm:col-span-2" data-segredo @if ($urlRevelar) data-url="{{ $urlRevelar }}" @endif data-campo="anotacoes">
            <div class="flex items-center justify-between">
                <label for="anotacoes" class="rotulo-formulario">Anotações</label>
                @if ($preenchidos['anotacoes'])
                    <button type="button" class="mb-1 text-xs text-accent hover:underline" data-carregar-segredo>Carregar atual</button>
                @endif
            </div>
            <textarea id="anotacoes" name="anotacoes" rows="3" maxlength="5000" class="campo-formulario" data-campo-segredo spellcheck="false"
                      placeholder="{{ $preenchidos['anotacoes'] ? 'Anotações guardadas (deixe em branco para manter)' : 'Porta, banco, chave PIN, perguntas de segurança…' }}"></textarea>
            <x-erro-campo campo="anotacoes" />
            @if ($preenchidos['anotacoes'])
                <label class="mt-1 inline-flex items-center gap-2 text-xs text-ink-muted">
                    <input type="checkbox" name="limpar[]" value="anotacoes" class="caixa-selecao"> Apagar as anotações guardadas
                </label>
            @endif
            <p class="mt-1 text-xs text-ink-subtle">Usuário, senha e anotações são criptografados antes de ir para o banco.</p>
        </div>

        <div class="flex justify-end gap-2 border-t border-line pt-4 sm:col-span-2">
            <button type="button" class="botao botao-secundario" data-fechar-modal>Cancelar</button>
            <button type="submit" class="botao botao-primario">Salvar</button>
        </div>
    </form>
@endsection

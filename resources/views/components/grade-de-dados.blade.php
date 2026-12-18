{{--
    Tabela de dados (componente React em resources/js/grade). A definição vem de uma classe em app/Tabelas:
    colunas, estado inicial, primeira página de linhas e visões salvas do usuário.
    O JSON fica num <script type="application/json"> (não executável); JSON_HEX_TAG impede fechar a tag.
--}}
@props(['definicao'])

<div class="ds" data-grade-de-dados>
    <script type="application/json" data-definicao-da-grade>{!! json_encode($definicao, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR) !!}</script>
    <div data-raiz-da-grade>
        <div class="grid h-64 place-items-center rounded-card border border-line bg-surface text-body text-ink-subtle">Carregando tabela…</div>
    </div>
    <noscript><p class="mt-2 text-body text-danger">Ative o JavaScript do navegador para usar esta tabela.</p></noscript>
</div>

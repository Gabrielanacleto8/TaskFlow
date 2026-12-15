/**
 * Abas acessíveis ([role=tablist]): alterna os painéis dentro do mesmo [data-abas].
 */
export function selecionarAba(botao) {
    const grupo = botao.closest('[data-abas]');

    if (!grupo) {
        return;
    }

    grupo.querySelectorAll('[data-aba]').forEach((aba) => {
        const ativa = aba === botao;
        aba.setAttribute('aria-selected', ativa ? 'true' : 'false');
        aba.tabIndex = ativa ? 0 : -1;
        grupo.querySelector(`#${aba.dataset.aba}`)?.toggleAttribute('hidden', !ativa);
    });

    botao.focus();
}

/** Setas esquerda/direita navegam entre as abas, como recomenda o padrão ARIA. */
export function tratarTeclaNasAbas(evento) {
    const abaAtual = evento.target.closest?.('[data-aba]');

    if (!abaAtual || !['ArrowLeft', 'ArrowRight'].includes(evento.key)) {
        return;
    }

    const abas = [...abaAtual.closest('[role="tablist"]').querySelectorAll('[data-aba]')];
    const passo = evento.key === 'ArrowRight' ? 1 : -1;
    const proxima = abas[(abas.indexOf(abaAtual) + passo + abas.length) % abas.length];

    evento.preventDefault();
    selecionarAba(proxima);
}

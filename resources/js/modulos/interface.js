/**
 * Comportamentos gerais da interface: tema claro/escuro, menu lateral em telas pequenas
 * e recolhimento do menu lateral em telas grandes.
 */

/**
 * Alterna entre claro e escuro a partir do tema que está visível agora
 * (inclusive quando ele vem do aparelho, em data-theme="system").
 */
export function alternarTema() {
    const raiz = document.documentElement;
    const aparelhoEscuro = window.matchMedia('(prefers-color-scheme: dark)').matches;
    const temaEscuroVisivel = raiz.dataset.theme === 'dark' || (raiz.dataset.theme === 'system' && aparelhoEscuro);

    raiz.dataset.theme = temaEscuroVisivel ? 'light' : 'dark';
    localStorage.setItem('tema', raiz.dataset.theme);
}

export function alternarMenuLateral() {
    const menu = document.querySelector('[data-menu-lateral]');
    const fundo = document.querySelector('[data-fundo-menu]');
    const abrir = menu?.dataset.aberto !== 'true';

    if (menu) {
        menu.dataset.aberto = String(abrir);
    }

    if (fundo) {
        fundo.dataset.aberto = String(abrir);
    }
}

function atualizarBotaoDeRecolher(recolhido) {
    const botao = document.querySelector('[data-recolher-menu]');
    if (!botao) {
        return;
    }

    const texto = recolhido ? 'Expandir menu lateral' : 'Recolher menu lateral';
    botao.setAttribute('aria-label', texto);
    botao.setAttribute('aria-expanded', String(!recolhido));
    botao.title = texto;
}

/**
 * Recolhe o menu lateral para uma faixa só com ícones (ou o expande), lembrando a escolha.
 */
export function alternarRecolhimentoDoMenu() {
    const raiz = document.documentElement;
    const recolher = raiz.dataset.menuRecolhido !== 'true';

    raiz.dataset.menuRecolhido = String(recolher);
    localStorage.setItem('menu-recolhido', String(recolher));
    atualizarBotaoDeRecolher(recolher);
}

export function inicializarRecolhimentoDoMenu() {
    atualizarBotaoDeRecolher(document.documentElement.dataset.menuRecolhido === 'true');
}

/**
 * Abre ou fecha o painel de filtros (Dashboard e Quadro).
 */
export function alternarPainelDeFiltros(botao) {
    const painel = document.getElementById(botao.getAttribute('aria-controls'));
    if (!painel) {
        return;
    }

    painel.hidden = !painel.hidden;
    document.querySelectorAll(`[data-alternar-painel-filtros][aria-controls="${painel.id}"][aria-expanded]`).forEach((elemento) => {
        elemento.setAttribute('aria-expanded', String(!painel.hidden));
    });

    if (!painel.hidden) {
        painel.querySelector('select, input')?.focus();
    }
}

/**
 * Filtros de coluna da tabela, no estilo do Excel: painel (popover) junto ao funil,
 * pesquisa na lista, "Selecionar tudo" e envio só do que restringe de fato.
 */

const DISTANCIA_DO_BOTAO = 6;
const MARGEM_DA_TELA = 8;

// Um painel pode ser aberto por mais de um botão (título da coluna e chip da barra de filtros):
// guarda o último clicado, para posicionar o painel junto dele.
const ultimoBotaoPorPainel = new Map();

function botaoQueAbre(painel) {
    const ultimo = ultimoBotaoPorPainel.get(painel.id);
    if (ultimo?.isConnected && ultimo.getClientRects().length > 0) {
        return ultimo;
    }

    // Aberto por um item de menu (já fechado): usa outro botão visível do mesmo painel ou a âncora da barra de filtros.
    const visiveis = [...document.querySelectorAll(`[popovertarget="${CSS.escape(painel.id)}"]:not([popovertargetaction="hide"])`)]
        .filter((botao) => botao.getClientRects().length > 0 && !botao.closest('[popover]'));

    return visiveis[0] ?? document.querySelector('[data-ancora-filtros]');
}

function posicionarPainel(painel) {
    const botao = botaoQueAbre(painel);
    if (!botao) {
        return;
    }

    const retanguloDoBotao = botao.getBoundingClientRect();
    const larguraDoPainel = painel.offsetWidth;
    const alturaDoPainel = painel.offsetHeight;

    let esquerda = Math.min(retanguloDoBotao.left, window.innerWidth - larguraDoPainel - MARGEM_DA_TELA);
    esquerda = Math.max(MARGEM_DA_TELA, esquerda);

    let topo = retanguloDoBotao.bottom + DISTANCIA_DO_BOTAO;
    if (topo + alturaDoPainel > window.innerHeight - MARGEM_DA_TELA) {
        // Sem espaço abaixo: abre acima do botão (ou o mais alto possível).
        topo = Math.max(MARGEM_DA_TELA, retanguloDoBotao.top - alturaDoPainel - DISTANCIA_DO_BOTAO);
    }

    painel.style.left = `${esquerda}px`;
    painel.style.top = `${topo}px`;
}

function itensVisiveis(formulario) {
    return [...formulario.querySelectorAll('[data-item-filtro]')].filter((item) => !item.hidden);
}

function atualizarSelecionarTudo(formulario) {
    const selecionarTudo = formulario.querySelector('[data-selecionar-tudo]');
    if (!selecionarTudo) {
        return;
    }

    const caixas = itensVisiveis(formulario).map((item) => item.querySelector('[data-opcao-filtro]'));
    const marcadas = caixas.filter((caixa) => caixa.checked).length;

    selecionarTudo.checked = caixas.length > 0 && marcadas === caixas.length;
    selecionarTudo.indeterminate = marcadas > 0 && marcadas < caixas.length;
    formulario.querySelector('[data-aviso-filtro]')?.classList.add('hidden');
}

function pesquisarNaLista(campo) {
    const formulario = campo.form;
    const termo = campo.value.trim().toLocaleLowerCase('pt-BR');
    let encontrados = 0;

    formulario.querySelectorAll('[data-item-filtro]').forEach((item) => {
        const texto = item.querySelector('[data-texto-opcao]').textContent.toLocaleLowerCase('pt-BR');
        item.hidden = termo !== '' && !texto.includes(termo);
        encontrados += item.hidden ? 0 : 1;
    });

    formulario.querySelector('[data-sem-resultados]')?.classList.toggle('hidden', encontrados > 0);
    atualizarSelecionarTudo(formulario);
}

function prepararEnvio(evento) {
    const formulario = evento.target;
    const caixas = [...formulario.querySelectorAll('[data-opcao-filtro]')];
    if (caixas.length === 0) {
        return;
    }

    // Com pesquisa ativa, vale só o que aparece (como no Excel).
    const pesquisando = formulario.querySelector('[data-pesquisa-filtro]')?.value.trim();
    const consideradas = pesquisando
        ? itensVisiveis(formulario).map((item) => item.querySelector('[data-opcao-filtro]'))
        : caixas;
    const marcadas = consideradas.filter((caixa) => caixa.checked);

    if (marcadas.length === 0) {
        evento.preventDefault();
        formulario.querySelector('[data-aviso-filtro]')?.classList.remove('hidden');
        return;
    }

    if (!pesquisando && marcadas.length === caixas.length) {
        // Tudo marcado equivale a não filtrar: a coluna sai da URL.
        caixas.forEach((caixa) => (caixa.disabled = true));
        return;
    }

    caixas.filter((caixa) => !consideradas.includes(caixa)).forEach((caixa) => (caixa.disabled = true));
}

export function inicializarFiltrosDaTabela() {
    const paineis = document.querySelectorAll('[data-painel-filtro-coluna]');
    if (paineis.length === 0) {
        return;
    }

    document.addEventListener('click', (evento) => {
        const botao = evento.target.closest?.('[popovertarget]:not([popovertargetaction="hide"])');
        if (botao) {
            ultimoBotaoPorPainel.set(botao.getAttribute('popovertarget'), botao);
        }
    }, true);

    paineis.forEach((painel) => {
        const formulario = painel.querySelector('form');
        atualizarSelecionarTudo(formulario);

        painel.addEventListener('toggle', (evento) => {
            if (evento.newState === 'open') {
                posicionarPainel(painel);
                painel.querySelector('[data-pesquisa-filtro], input[type="search"], input[type="date"]')?.focus();
            } else {
                // Ao cancelar, volta ao estado da URL.
                formulario.reset();
                const pesquisa = formulario.querySelector('[data-pesquisa-filtro]');
                if (pesquisa) {
                    pesquisarNaLista(pesquisa);
                }
                atualizarSelecionarTudo(formulario);
            }
        });

        formulario.addEventListener('submit', prepararEnvio);

        formulario.addEventListener('input', (evento) => {
            if (evento.target.matches('[data-pesquisa-filtro]')) {
                pesquisarNaLista(evento.target);
            }
        });

        formulario.addEventListener('change', (evento) => {
            if (evento.target.matches('[data-selecionar-tudo]')) {
                itensVisiveis(formulario).forEach((item) => {
                    item.querySelector('[data-opcao-filtro]').checked = evento.target.checked;
                });
            }
            atualizarSelecionarTudo(formulario);
        });
    });

    const reposicionarAberto = () => {
        const aberto = document.querySelector('[data-painel-filtro-coluna]:popover-open');
        if (aberto) {
            posicionarPainel(aberto);
        }
    };
    window.addEventListener('resize', reposicionarAberto);
    document.addEventListener('scroll', reposicionarAberto, { passive: true });
}

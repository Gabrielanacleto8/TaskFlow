/**
 * Modo de seleção da tabela do Acompanhamento: o botão "Selecionar" mostra as caixas
 * e, enquanto ativo, o clique em qualquer ponto da linha a seleciona em vez de abrir o modal.
 * As demandas selecionadas podem ser finalizadas de uma vez.
 */
import { confirmar } from './confirmacao';
import { enviarRequisicao } from './requisicao';
import { notificar, notificarAposRecarregar } from './notificacoes';

const caixasDasLinhas = (area) => [...area.querySelectorAll('[data-selecionar-linha]')];

function idsSelecionados(area) {
    return caixasDasLinhas(area).filter((caixa) => caixa.checked).map((caixa) => Number(caixa.value));
}

function atualizarBarra(area) {
    const caixas = caixasDasLinhas(area);
    const quantidade = caixas.filter((caixa) => caixa.checked).length;
    const selecionarTodas = area.querySelector('[data-selecionar-todas]');

    area.querySelector('[data-contador-selecao]').textContent =
        quantidade === 0 ? 'Clique nas linhas para selecioná-las'
            : quantidade === 1 ? '1 demanda selecionada' : `${quantidade} demandas selecionadas`;
    area.querySelector('[data-finalizar-selecionadas]').disabled = quantidade === 0;

    if (selecionarTodas) {
        selecionarTodas.checked = quantidade > 0 && quantidade === caixas.length;
        selecionarTodas.indeterminate = quantidade > 0 && quantidade < caixas.length;
    }
}

function limparSelecao(area) {
    area.querySelectorAll('[data-selecionar-linha], [data-selecionar-todas]').forEach((caixa) => {
        caixa.checked = false;
        caixa.indeterminate = false;
    });
    atualizarBarra(area);
}

function definirModoSelecao(area, ativo) {
    const botao = area.querySelector('[data-alternar-modo-selecao]');

    area.toggleAttribute('data-modo-selecao', ativo);
    area.querySelector('[data-barra-selecao]').hidden = !ativo;
    botao.setAttribute('aria-pressed', ativo ? 'true' : 'false');
    botao.querySelector('[data-rotulo-modo-selecao]').textContent = ativo ? 'Cancelar seleção' : 'Selecionar';

    if (!ativo) {
        limparSelecao(area);
    }
}

async function finalizarSelecionadas(area, botao) {
    const ids = idsSelecionados(area);

    if (ids.length === 0) {
        return;
    }

    const pergunta = ids.length === 1
        ? 'Finalizar a demanda selecionada? Ela será enviada para o Histórico.'
        : `Finalizar as ${ids.length} demandas selecionadas? Elas serão enviadas para o Histórico.`;

    if (!(await confirmar(pergunta))) {
        return;
    }

    botao.disabled = true;

    try {
        const resposta = await enviarRequisicao(area.dataset.urlFinalizar, { metodo: 'PATCH', corpo: { ids } });
        notificarAposRecarregar(resposta.message);
        window.location.reload();
    } catch (erro) {
        notificar(erro.message, 'erro');
        botao.disabled = false;
    }
}

/**
 * Chamado antes do tratamento geral de cliques. No modo de seleção, qualquer clique numa linha
 * da tabela marca/desmarca a linha e não abre o modal nem dispara as ações da linha.
 * Retorna true quando o clique foi tratado aqui.
 */
export function tratarCliqueNoModoSelecao(evento) {
    const linha = evento.target.closest('[data-modo-selecao] tbody tr');
    const caixa = linha?.querySelector('[data-selecionar-linha]');

    if (!caixa) {
        return false;
    }

    // Na própria caixa, o navegador já alterna a marcação (o evento "change" atualiza a barra).
    if (evento.target !== caixa) {
        evento.preventDefault();
        caixa.checked = !caixa.checked;
        atualizarBarra(linha.closest('[data-selecao-em-lote]'));
    }

    return true;
}

export function inicializarSelecaoEmLote() {
    document.querySelectorAll('[data-selecao-em-lote]').forEach((area) => {
        area.addEventListener('change', (evento) => {
            if (evento.target.matches('[data-selecionar-todas]')) {
                caixasDasLinhas(area).forEach((caixa) => {
                    caixa.checked = evento.target.checked;
                });
            }

            if (evento.target.matches('[data-selecionar-todas], [data-selecionar-linha]')) {
                atualizarBarra(area);
            }
        });

        area.addEventListener('click', (evento) => {
            const botaoFinalizar = evento.target.closest('[data-finalizar-selecionadas]');

            if (botaoFinalizar) {
                finalizarSelecionadas(area, botaoFinalizar);
            } else if (evento.target.closest('[data-limpar-selecao]')) {
                limparSelecao(area);
            } else if (evento.target.closest('[data-alternar-modo-selecao]')) {
                definirModoSelecao(area, !area.hasAttribute('data-modo-selecao'));
            }
        });

        // Esc sai do modo de seleção (quando nenhum modal ou painel está aberto).
        document.addEventListener('keydown', (evento) => {
            if (evento.key === 'Escape' && area.hasAttribute('data-modo-selecao') && !document.querySelector('dialog[open], :popover-open')) {
                definirModoSelecao(area, false);
            }
        });
    });
}

/**
 * Ações rápidas (finalizar, reabrir, excluir) disparadas por botões com [data-acao-remota].
 */
import { confirmar } from './confirmacao';
import { posicionarCartaoAtualizado, quadroKanbanPresente } from './kanban';
import { fecharModal } from './modal';
import { enviarRequisicao } from './requisicao';
import { navegarAposSucesso, notificar, notificarAposRecarregar } from './notificacoes';

export async function executarAcaoRemota(botao) {
    const { url, metodo, confirmacao, rotuloConfirmacao, corpo } = botao.dataset;

    if (confirmacao && !(await confirmar(confirmacao, rotuloConfirmacao))) {
        return;
    }

    botao.disabled = true;

    try {
        const corpoParsed = corpo ? JSON.parse(corpo) : null;
        const resposta = await enviarRequisicao(url, { metodo, corpo: corpoParsed });

        // No Kanban, o cartão é atualizado sem recarregar a página.
        if (quadroKanbanPresente() && resposta.cartao) {
            posicionarCartaoAtualizado(resposta.cartao);
            fecharModal();
            notificar(resposta.message);

            return;
        }

        notificarAposRecarregar(resposta.message);
        navegarAposSucesso(resposta);
    } catch (erro) {
        notificar(erro.message, 'erro');
        botao.disabled = false;
    }
}

/**
 * Modal genérico: carrega do servidor o conteúdo (formulários e detalhes) e o exibe.
 */
import { enviarRequisicao } from './requisicao';
import { notificar } from './notificacoes';

function obterModal() {
    return document.querySelector('[data-modal]');
}

export function modalEstaAberto() {
    return obterModal()?.open ?? false;
}

/** Linha da tabela cuja demanda está aberta no modal: fica destacada até o modal fechar. */
function marcarLinhaAberta(origem) {
    const linha = origem?.closest?.('tr[data-abrir-modal]');

    if (!linha) {
        return;
    }

    document.querySelectorAll('tr[data-aberta]').forEach((outra) => outra.removeAttribute('data-aberta'));
    linha.setAttribute('data-aberta', '');
}

/** O nome acessível da janela vem do título do conteúdo (id="titulo-modal"). */
function nomearModal(modal) {
    if (modal.querySelector('#titulo-modal')) {
        modal.setAttribute('aria-labelledby', 'titulo-modal');
        modal.removeAttribute('aria-label');
    } else {
        modal.removeAttribute('aria-labelledby');
        modal.setAttribute('aria-label', 'Janela');
    }
}

export async function abrirModal(url, origem = null) {
    const modal = obterModal();

    try {
        const html = await enviarRequisicao(url, { formato: 'html' });
        modal.querySelector('[data-conteudo-modal]').innerHTML = html;
        nomearModal(modal);
        marcarLinhaAberta(origem);

        // showModal(): Esc fecha e o restante da página fica inerte (o foco não sai da janela).
        if (!modal.open) {
            modal.showModal();
        }

        modal.querySelector('[autofocus]')?.focus();
    } catch (erro) {
        notificar(erro.message, 'erro');
    }
}

export function fecharModal() {
    const modal = obterModal();

    if (modal?.open) {
        modal.close();
    }
}

export function inicializarModal() {
    const modal = obterModal();

    if (!modal) {
        return;
    }

    // Clique no fundo escurecido NÃO fecha o modal: só o X ou os botões de fechar/cancelar,
    // para não perder o que foi digitado por um clique acidental.

    modal.addEventListener('close', () => {
        modal.querySelector('[data-conteudo-modal]').innerHTML = '';
        document.querySelectorAll('tr[data-aberta]').forEach((linha) => linha.removeAttribute('data-aberta'));
    });
}

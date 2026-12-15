/**
 * Quadro Kanban: arrastar e soltar cartões entre colunas atualiza o status no backend.
 */
import Sortable from 'sortablejs';
import { enviarRequisicao } from './requisicao';
import { notificar } from './notificacoes';

function obterQuadro() {
    return document.querySelector('[data-quadro-kanban]');
}

export function quadroKanbanPresente() {
    return obterQuadro() !== null;
}

function atualizarContadores() {
    obterQuadro()?.querySelectorAll('[data-coluna-kanban]').forEach((coluna) => {
        const quantidade = coluna.querySelectorAll('[data-cartao-demanda]').length;
        coluna.querySelector('[data-contador-coluna]').textContent = quantidade;
        coluna.querySelector('[data-coluna-vazia]')?.classList.toggle('hidden', quantidade > 0);
    });
}

function criarElementoDoCartao(html) {
    const modelo = document.createElement('template');
    modelo.innerHTML = html.trim();

    return modelo.content.firstElementChild;
}

/**
 * Coloca o cartão atualizado (HTML vindo do servidor) na coluna do seu status.
 * Se a coluna não estiver visível (filtro por status), o cartão sai do quadro.
 */
export function posicionarCartaoAtualizado(htmlDoCartao) {
    const novoCartao = criarElementoDoCartao(htmlDoCartao);
    const quadro = obterQuadro();
    const cartaoAtual = quadro.querySelector(`[data-cartao-demanda][data-id="${novoCartao.dataset.id}"]`);
    const listaDeDestino = quadro.querySelector(`[data-lista-kanban][data-status="${novoCartao.dataset.status}"]`);

    if (cartaoAtual && cartaoAtual.parentElement === listaDeDestino) {
        cartaoAtual.replaceWith(novoCartao);
    } else {
        cartaoAtual?.remove();
        listaDeDestino?.prepend(novoCartao);
    }

    atualizarContadores();
}

async function aoSoltarCartao(evento) {
    const { item: cartao, from: listaDeOrigem, to: listaDeDestino, oldIndex: posicaoOriginal } = evento;

    if (listaDeOrigem === listaDeDestino) {
        return;
    }

    atualizarContadores();

    try {
        const resposta = await enviarRequisicao(cartao.dataset.urlStatus, {
            metodo: 'PATCH',
            corpo: { status: listaDeDestino.dataset.status },
        });

        posicionarCartaoAtualizado(resposta.cartao);
        notificar(resposta.message);
    } catch (erro) {
        // Desfaz a movimentação visual quando o backend recusa a alteração.
        listaDeOrigem.insertBefore(cartao, listaDeOrigem.children[posicaoOriginal] ?? null);
        atualizarContadores();
        notificar(erro.message, 'erro');
    }
}

export function inicializarKanban() {
    obterQuadro()?.querySelectorAll('[data-lista-kanban]').forEach((lista) => {
        Sortable.create(lista, {
            group: 'kanban',
            sort: false, // A ordem dentro da coluna é definida por prioridade e prazo.
            animation: 150,
            delay: 150,
            delayOnTouchOnly: true, // Permite rolar a tela no celular sem arrastar sem querer.
            ghostClass: 'cartao-kanban-fantasma',
            dragClass: 'cartao-kanban-arrastando',
            filter: '[data-acao-remota]',
            preventOnFilter: false,
            onEnd: aoSoltarCartao,
        });
    });
}

/**
 * Reordenação das etapas de um processo (arrastar pela alça). A nova ordem é gravada no servidor;
 * em caso de erro, a lista volta à ordem anterior.
 */
import Sortable from 'sortablejs';
import { notificar } from './notificacoes';
import { enviarRequisicao } from './requisicao';

function renumerar(lista) {
    lista.querySelectorAll('[data-etapa-id]').forEach((item, indice) => {
        item.querySelector('[data-numero-etapa]').textContent = indice + 1;
    });
}

export function inicializarOrdenacaoDeEtapas() {
    const lista = document.querySelector('[data-etapas-ordenaveis]');

    if (!lista) {
        return;
    }

    let ordemAnterior = [];

    const ordenavel = Sortable.create(lista, {
        handle: '[data-alca-etapa]',
        animation: 150,
        dataIdAttr: 'data-etapa-id',
        onStart: () => {
            ordemAnterior = ordenavel.toArray();
        },
        onEnd: async (evento) => {
            if (evento.oldIndex === evento.newIndex) {
                return;
            }

            renumerar(lista);

            try {
                const resposta = await enviarRequisicao(lista.dataset.urlReordenar, {
                    metodo: 'PATCH',
                    corpo: { etapas: ordenavel.toArray().map(Number) },
                });
                notificar(resposta.message);
            } catch (erro) {
                ordenavel.sort(ordemAnterior, true);
                renumerar(lista);
                notificar(erro.message, 'erro');
            }
        },
    });
}

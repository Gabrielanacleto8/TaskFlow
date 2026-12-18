/**
 * Busca de telas e ações da barra superior ([data-busca-global]).
 * Filtra as opções pelo texto (sem diferenciar acentos), navega com as setas,
 * abre com Enter e fecha com Esc. Ctrl K (ou ⌘ K) leva o foco para o campo.
 */
function normalizar(texto) {
    return texto.normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase().trim();
}

export function inicializarBuscaGlobal() {
    const raiz = document.querySelector('[data-busca-global]');
    if (!raiz) {
        return;
    }

    const campo = raiz.querySelector('[data-campo-busca-global]');
    const lista = raiz.querySelector('[role="listbox"]');
    const vazia = raiz.querySelector('[data-busca-global-vazia]');
    const opcoes = [...raiz.querySelectorAll('[data-opcao-busca-global]')];
    let visiveis = opcoes;
    let ativa = -1;

    function marcar(indice) {
        visiveis.forEach((opcao, posicao) => opcao.setAttribute('aria-selected', String(posicao === indice)));
        ativa = indice;

        if (indice >= 0) {
            campo.setAttribute('aria-activedescendant', visiveis[indice].id);
            visiveis[indice].scrollIntoView({ block: 'nearest' });
        } else {
            campo.removeAttribute('aria-activedescendant');
        }
    }

    function filtrar() {
        const termo = normalizar(campo.value);
        visiveis = opcoes.filter((opcao) => {
            const corresponde = normalizar(opcao.textContent).includes(termo);
            opcao.hidden = !corresponde;
            return corresponde;
        });
        vazia.hidden = visiveis.length > 0;
        marcar(visiveis.length > 0 ? 0 : -1);
    }

    function abrir() {
        lista.hidden = false;
        campo.setAttribute('aria-expanded', 'true');
        filtrar();
    }

    function fechar() {
        lista.hidden = true;
        campo.setAttribute('aria-expanded', 'false');
        marcar(-1);
    }

    campo.addEventListener('focus', abrir);
    campo.addEventListener('input', abrir);

    campo.addEventListener('keydown', (evento) => {
        if (evento.key === 'ArrowDown' || evento.key === 'ArrowUp') {
            evento.preventDefault();
            if (lista.hidden) {
                abrir();
                return;
            }
            if (visiveis.length > 0) {
                const passo = evento.key === 'ArrowDown' ? 1 : -1;
                marcar((ativa + passo + visiveis.length) % visiveis.length);
            }
        } else if (evento.key === 'Enter' && ativa >= 0) {
            evento.preventDefault();
            const opcao = visiveis[ativa];
            fechar();
            campo.value = '';
            campo.blur();
            opcao.click();
        } else if (evento.key === 'Escape') {
            fechar();
            campo.blur();
        }
    });

    // Fecha ao sair da busca (clique ou Tab para fora).
    raiz.addEventListener('focusout', (evento) => {
        if (!raiz.contains(evento.relatedTarget)) {
            fechar();
        }
    });

    // Escolher com o mouse fecha a lista e limpa o campo.
    lista.addEventListener('click', () => {
        fechar();
        campo.value = '';
    });

    lista.addEventListener('mousemove', (evento) => {
        const opcao = evento.target.closest('[data-opcao-busca-global]');
        if (opcao && visiveis.indexOf(opcao) !== ativa) {
            marcar(visiveis.indexOf(opcao));
        }
    });

    document.addEventListener('keydown', (evento) => {
        if ((evento.ctrlKey || evento.metaKey) && evento.key.toLowerCase() === 'k') {
            evento.preventDefault();
            campo.focus();
            campo.select();
        }
    });
}

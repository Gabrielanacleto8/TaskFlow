/**
 * Escolha das colunas visíveis de uma tabela. A escolha é guardada no navegador, por tabela.
 * Células e cabeçalhos com data-coluna="x" somem quando a coluna "x" é desmarcada.
 */
const prefixoDaChave = 'taskflow:colunas-ocultas:';

function lerOcultas(tabela) {
    try {
        return new Set(JSON.parse(localStorage.getItem(prefixoDaChave + tabela) ?? '[]'));
    } catch {
        return new Set();
    }
}

function aplicar(seletor, ocultas) {
    const nome = seletor.dataset.seletorColunas;
    const tabela = document.querySelector(`[data-colunas-da-tabela="${CSS.escape(nome)}"]`);

    tabela?.querySelectorAll('[data-coluna]').forEach((celula) => {
        celula.classList.toggle('coluna-oculta', ocultas.has(celula.dataset.coluna));
    });

    seletor.querySelectorAll('[data-alternar-coluna]').forEach((caixa) => {
        caixa.checked = !ocultas.has(caixa.value);
    });

    localStorage.setItem(prefixoDaChave + nome, JSON.stringify([...ocultas]));
}

export function inicializarSeletoresDeColunas() {
    document.querySelectorAll('[data-seletor-colunas]').forEach((seletor) => {
        aplicar(seletor, lerOcultas(seletor.dataset.seletorColunas));

        seletor.addEventListener('change', (evento) => {
            if (!evento.target.matches('[data-alternar-coluna]')) {
                return;
            }

            const ocultas = new Set(
                [...seletor.querySelectorAll('[data-alternar-coluna]')].filter((caixa) => !caixa.checked).map((caixa) => caixa.value),
            );
            aplicar(seletor, ocultas);
        });

        seletor.addEventListener('click', (evento) => {
            if (evento.target.closest('[data-restaurar-colunas]')) {
                aplicar(seletor, new Set());
            }
        });
    });

    // Clique fora ou Esc fecham o menu de colunas.
    document.addEventListener('click', (evento) => {
        document.querySelectorAll('[data-seletor-colunas][open]').forEach((seletor) => {
            if (!seletor.contains(evento.target)) {
                seletor.open = false;
            }
        });
    });
    document.addEventListener('keydown', (evento) => {
        if (evento.key === 'Escape') {
            document.querySelectorAll('[data-seletor-colunas][open]').forEach((seletor) => {
                seletor.open = false;
                seletor.querySelector('summary')?.focus();
            });
        }
    });
}

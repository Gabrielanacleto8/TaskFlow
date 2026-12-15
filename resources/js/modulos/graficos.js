/**
 * Gráficos do dashboard: dica flutuante (mouse e teclado) e rótulos internos que só aparecem quando cabem.
 * As dicas complementam: todos os valores também estão nos rótulos, na legenda ou na visão em tabela.
 */

const SELETOR_COM_DICA = '[data-dica-titulo]';
let elementoDaDica = null;

function obterElementoDaDica() {
    if (!elementoDaDica) {
        elementoDaDica = document.createElement('div');
        elementoDaDica.setAttribute('role', 'tooltip');
        elementoDaDica.className = 'pointer-events-none fixed z-50 hidden min-w-36 rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs shadow-lg';
        document.body.appendChild(elementoDaDica);
    }

    return elementoDaDica;
}

/**
 * Monta a dica com textContent (nomes de empresas e usuários são dados, nunca HTML).
 * O valor vem em destaque; o nome da série, em seguida.
 */
function preencherDica(alvo) {
    const dica = obterElementoDaDica();
    dica.replaceChildren();

    const titulo = document.createElement('p');
    titulo.className = 'mb-1 text-slate-500';
    titulo.textContent = alvo.dataset.dicaTitulo;
    dica.appendChild(titulo);

    JSON.parse(alvo.dataset.dicaItens ?? '[]').forEach(({ valor, rotulo, cor }) => {
        const linha = document.createElement('p');
        linha.className = 'flex items-center gap-2';

        const traco = document.createElement('span');
        traco.className = `h-0.5 w-3 rounded-full ${cor}`;

        const textoDoValor = document.createElement('span');
        textoDoValor.className = 'font-semibold text-slate-900 tabular-nums';
        textoDoValor.textContent = valor;

        const textoDoRotulo = document.createElement('span');
        textoDoRotulo.className = 'text-slate-600';
        textoDoRotulo.textContent = rotulo;

        linha.append(traco, textoDoValor, textoDoRotulo);
        dica.appendChild(linha);
    });

    return dica;
}

function posicionarDica(dica, alvo) {
    const area = alvo.getBoundingClientRect();
    dica.classList.remove('hidden');

    const largura = dica.offsetWidth;
    const altura = dica.offsetHeight;
    const esquerda = Math.min(Math.max(8, area.left + area.width / 2 - largura / 2), window.innerWidth - largura - 8);
    const acimaDoAlvo = area.top - altura - 8;

    dica.style.left = `${esquerda}px`;
    dica.style.top = `${acimaDoAlvo >= 8 ? acimaDoAlvo : area.bottom + 8}px`;
}

function exibirDica(evento) {
    const alvo = evento.target.closest?.(SELETOR_COM_DICA);

    if (alvo) {
        posicionarDica(preencherDica(alvo), alvo);
    }
}

function ocultarDica(evento) {
    const alvo = evento.target.closest?.(SELETOR_COM_DICA);

    if (alvo && !alvo.contains(evento.relatedTarget)) {
        elementoDaDica?.classList.add('hidden');
    }
}

/**
 * Rótulo dentro de uma parte da barra só aparece se couber inteiro (nunca cortado).
 */
function ajustarRotulosInternos() {
    document.querySelectorAll('[data-rotulo-interno]').forEach((rotulo) => {
        rotulo.hidden = false;
        const parte = rotulo.parentElement;
        const espacoDisponivel = parte.clientWidth - 16;

        rotulo.hidden = rotulo.offsetWidth > espacoDisponivel;
    });
}

export function inicializarGraficos() {
    if (!document.querySelector(SELETOR_COM_DICA)) {
        return;
    }

    document.addEventListener('pointerover', exibirDica);
    document.addEventListener('pointerout', ocultarDica);
    document.addEventListener('focusin', exibirDica);
    document.addEventListener('focusout', ocultarDica);
    window.addEventListener('scroll', () => elementoDaDica?.classList.add('hidden'), { passive: true });

    ajustarRotulosInternos();
    window.addEventListener('resize', ajustarRotulosInternos);
}

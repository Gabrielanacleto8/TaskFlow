/**
 * Menus suspensos ([popover][data-menu-flutuante]): abrem junto do botão que os acionou,
 * alinhados à direita dele quando não cabem à esquerda. Também cuida do atalho "/" da busca.
 */
const DISTANCIA = 4;
const MARGEM = 8;

function posicionar(menu, botao) {
    const retangulo = botao.getBoundingClientRect();
    let esquerda = retangulo.left;
    if (esquerda + menu.offsetWidth > window.innerWidth - MARGEM) {
        esquerda = retangulo.right - menu.offsetWidth;
    }

    let topo = retangulo.bottom + DISTANCIA;
    if (topo + menu.offsetHeight > window.innerHeight - MARGEM) {
        topo = retangulo.top - menu.offsetHeight - DISTANCIA;
    }

    menu.style.left = `${Math.max(MARGEM, esquerda)}px`;
    menu.style.top = `${Math.max(MARGEM, topo)}px`;
}

export function inicializarMenus() {
    let ultimoBotao = null;

    document.addEventListener('click', (evento) => {
        ultimoBotao = evento.target.closest?.('[popovertarget]') ?? ultimoBotao;
    }, true);

    document.querySelectorAll('[data-menu-flutuante]').forEach((menu) => {
        menu.addEventListener('toggle', (evento) => {
            if (evento.newState === 'open' && ultimoBotao) {
                posicionar(menu, ultimoBotao);
            }
        });
    });

    const fecharMenusAbertos = () => document.querySelectorAll('[data-menu-flutuante]:popover-open').forEach((menu) => menu.hidePopover());
    window.addEventListener('resize', fecharMenusAbertos);
    document.addEventListener('scroll', fecharMenusAbertos, { capture: true, passive: true });

    // "/" fora de campos de texto leva o foco para a busca da página.
    document.addEventListener('keydown', (evento) => {
        if (evento.key !== '/' || evento.ctrlKey || evento.metaKey || evento.altKey) {
            return;
        }

        const alvo = evento.target;
        if (alvo.closest?.('input, textarea, select, [contenteditable="true"]')) {
            return;
        }

        const busca = document.querySelector('[data-atalho-busca]');
        if (busca) {
            evento.preventDefault();
            busca.focus();
            busca.select();
        }
    });
}

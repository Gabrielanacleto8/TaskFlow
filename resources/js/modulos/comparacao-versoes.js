/**
 * Comparação de versões: diferença por palavras (jsdiff), exibida sempre como texto.
 */
import { diffWordsWithSpace } from 'diff';

export function inicializarComparacaoDeVersoes() {
    const area = document.querySelector('[data-comparacao-versoes]');
    const fonte = document.querySelector('[data-textos-comparados]');

    if (!area || !fonte) {
        return;
    }

    const { de, para } = JSON.parse(fonte.textContent);
    const partes = diffWordsWithSpace(de ?? '', para ?? '');
    let incluidas = 0;
    let removidas = 0;

    const fragmento = document.createDocumentFragment();
    partes.forEach((parte) => {
        let elemento;
        if (parte.added) {
            elemento = document.createElement('ins');
            elemento.className = 'bg-emerald-100 text-emerald-900 no-underline';
            incluidas += 1;
        } else if (parte.removed) {
            elemento = document.createElement('del');
            elemento.className = 'bg-red-100 text-red-900';
            removidas += 1;
        } else {
            elemento = document.createElement('span');
        }
        elemento.textContent = parte.value;
        fragmento.append(elemento);
    });

    area.replaceChildren(fragmento);
    if (incluidas === 0 && removidas === 0) {
        area.textContent = 'Não há diferenças no conteúdo.';
    }

    const resumo = document.querySelector('[data-resumo-diferencas]');
    if (resumo) {
        resumo.textContent = `${incluidas} trecho(s) incluído(s), ${removidas} removido(s).`;
    }
}
